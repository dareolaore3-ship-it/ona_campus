<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\FeeCategory;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Programme;
use App\Models\Student;
use App\Services\Academic\AcademicCalendar;
use App\Services\Finance\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    use ActsForInstitution;

    public function index(AcademicCalendar $calendar)
    {
        $id = $this->institutionId();
        $year = request('academic_year', $calendar->currentAcademicYear($id));
        $invoices = Invoice::whereNull('cancelled_at')->where('academic_year', $year);
        $totals = [
            'billed' => (float) (clone $invoices)->sum('total'),
            'collected' => (float) (clone $invoices)->sum('amount_paid'),
            'pending_verification' => (float) FeePayment::where('status', 'pending')->sum('amount'),
            'invoices' => (clone $invoices)->count(),
            'overdue' => (clone $invoices)->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', now())->count(),
        ];
        $totals['outstanding'] = max(0, $totals['billed'] - $totals['collected']);

        return view('finance.index', [
            'year' => $year,
            'totals' => $totals,
            'pending' => FeePayment::with(['invoice.student.user', 'submitter'])->where('status', 'pending')->oldest()->limit(50)->get(),
            'recentInvoices' => Invoice::with('student.user')->latest()->limit(15)->get(),
            'currency' => $this->institution()->setting('currency'),
        ]);
    }

    public function setup(AcademicCalendar $calendar)
    {
        return view('finance.setup', [
            'categories' => FeeCategory::orderBy('name')->get(),
            'structures' => FeeStructure::with(['category', 'programme', 'department'])->orderByDesc('academic_year')->get(),
            'programmes' => Programme::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'year' => $calendar->currentAcademicYear($this->institutionId()),
            'currency' => $this->institution()->setting('currency'),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('fee_categories')->where('university_id', $this->institutionId())],
            'description' => 'nullable|string|max:500',
        ]);
        FeeCategory::create($data + ['university_id' => $this->institutionId()]);

        return $this->success('Fee category added.');
    }

    public function storeStructure(Request $request)
    {
        $id = $this->institutionId();
        $data = $request->validate([
            'fee_category_id' => ['required', Rule::exists('fee_categories', 'id')->where('university_id', $id)],
            'programme_id' => ['nullable', Rule::exists('programmes', 'id')->where('university_id', $id)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('university_id', $id)],
            'level' => 'nullable|in:1,2,3,4,5,6',
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'semester' => 'nullable|in:1,2,3',
            'amount' => 'required|numeric|min:0|max:100000000',
            'due_date' => 'nullable|date',
        ]);
        $structure = FeeStructure::create($data + ['university_id' => $id]);
        $this->logActivity('finance.structure_created', "Fee structure #{$structure->id} created ({$data['amount']})", FeeStructure::class, $structure->id);

        return $this->success('Fee structure added.');
    }

    public function destroyStructure(FeeStructure $structure)
    {
        $structure->delete();
        $this->logActivity('finance.structure_deleted', "Fee structure #{$structure->id} deleted", FeeStructure::class, $structure->id);

        return $this->success('Fee structure removed. Invoices already issued are not changed.');
    }

    public function generate(Request $request, BillingService $billing)
    {
        $id = $this->institutionId();
        $data = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'semester' => 'nullable|in:1,2,3',
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('university_id', $id)],
            'level' => 'nullable|in:1,2,3,4,5,6',
        ]);
        $students = Student::where('enrollment_status', 'active')
            ->when($data['department_id'] ?? null, fn ($q, $d) => $q->where('department_id', $d))
            ->when($data['level'] ?? null, fn ($q, $l) => $q->where('year', $l))->get();
        $created = 0;
        $skipped = 0;
        foreach ($students as $student) {
            $before = Invoice::where('student_id', $student->id)->where('academic_year', $data['academic_year'])->where('semester', $data['semester'] ?? null)->whereNull('cancelled_at')->exists();
            $invoice = $billing->invoiceStudent($student, $data['academic_year'], $data['semester'] ?? null, auth()->user());
            $invoice && ! $before ? $created++ : $skipped++;
        }

        return $this->success("{$created} invoice(s) issued; {$skipped} student(s) skipped (already invoiced or no matching fee structure).");
    }

    public function showInvoice(Invoice $invoice)
    {
        $invoice->load(['items', 'payments.submitter', 'payments.verifier', 'student.user']);

        return view('finance.invoice', ['invoice' => $invoice, 'currency' => $this->institution()->setting('currency'), 'methods' => FeePayment::METHODS]);
    }

    public function adjust(Request $request, Invoice $invoice, BillingService $billing)
    {
        $data = $request->validate(['description' => 'required|string|max:255', 'amount' => 'required|numeric|min:0.01', 'kind' => 'required|in:discount,scholarship,charge']);
        $billing->addAdjustment($invoice, $data['description'], (float) $data['amount'], $data['kind'], auth()->user());

        return $this->success('Invoice adjusted.');
    }

    public function cancel(Request $request, Invoice $invoice, BillingService $billing)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $billing->cancel($invoice, auth()->user(), $data['reason']);

        return $this->success('Invoice cancelled.');
    }

    /** Bursary records a payment received in person; it still needs a second check (verify). */
    public function recordPayment(Request $request, Invoice $invoice, BillingService $billing)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:' . implode(',', array_keys(FeePayment::METHODS)),
            'reference' => 'required|string|max:100|regex:/^[A-Za-z0-9\-\/_. ]+$/',
            'paid_on' => 'required|date|before_or_equal:today',
        ]);
        $billing->submitPayment($invoice, $data, auth()->user());

        return $this->success('Payment recorded as pending. Verify it against the bank statement to update the balance.');
    }

    public function verify(Request $request, FeePayment $payment, BillingService $billing)
    {
        $data = $request->validate(['decision' => 'required|in:verify,reject', 'note' => 'required_if:decision,reject|nullable|string|max:500']);
        $billing->verify($payment, auth()->user(), $data['decision'] === 'verify', $data['note'] ?? null);

        return $this->success($data['decision'] === 'verify' ? 'Payment verified and receipt issued.' : 'Payment rejected and the payer was told why.');
    }

    public function evidence(FeePayment $payment)
    {
        abort_unless($payment->evidence_path && Storage::disk('local')->exists($payment->evidence_path), 404);

        return Storage::disk('local')->download($payment->evidence_path, 'evidence-' . $payment->reference . '.' . pathinfo($payment->evidence_path, PATHINFO_EXTENSION));
    }

    public function report(Request $request, AcademicCalendar $calendar)
    {
        $year = $request->input('academic_year', $calendar->currentAcademicYear($this->institutionId()));
        $invoices = Invoice::with('student.user', 'student.department')->where('academic_year', $year)->orderBy('number')->get();

        return response()->streamDownload(function () use ($invoices) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice', 'Student ID', 'Name', 'Department', 'Session', 'Term', 'Total', 'Verified paid', 'Balance', 'Status', 'Due']);
            foreach ($invoices as $i) {
                fputcsv($out, [$i->number, $i->student->student_id, $i->student->user->name, $i->student->department?->name, $i->academic_year, $i->semester, $i->total, $i->amount_paid, $i->balance(), $i->status, $i->due_date?->toDateString()]);
            }
            fclose($out);
        }, "fees-report-{$year}.csv", ['Content-Type' => 'text/csv']);
    }
}
