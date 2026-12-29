<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Scholarship;
use App\Models\ScholarshipAward;
use App\Services\Finance\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Scholarships and discounts: defined once, applied to a student's invoice as a credit line. */
class ScholarshipController extends Controller
{
    use ActsForInstitution;

    public function index()
    {
        return view('finance.scholarships', [
            'scholarships' => Scholarship::withCount('awards')->withSum('awards', 'amount')->orderBy('name')->get(),
            'awards' => ScholarshipAward::with(['scholarship', 'student.user', 'invoice'])->latest()->limit(50)->get(),
            'currency' => $this->institution()->setting('currency'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('scholarships')->where('university_id', $this->institutionId())],
            'kind' => ['required', Rule::in(['scholarship', 'discount'])],
            'value_type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0.01', $request->input('value_type') === 'percent' ? 'max:100' : 'max:100000000'],
            'criteria' => 'nullable|string|max:1000',
        ]);
        Scholarship::create($data);

        return back()->with('success', ucfirst($data['kind']) . ' created.');
    }

    public function toggle(Scholarship $scholarship)
    {
        $scholarship->update(['is_active' => ! $scholarship->is_active]);

        return back()->with('success', $scholarship->is_active ? 'Reopened for new awards.' : 'Closed to new awards.');
    }

    /** Award to one invoice. The credit is the scholarship value, capped at the invoice's outstanding balance. */
    public function award(Request $request, BillingService $billing)
    {
        $data = $request->validate([
            'scholarship_id' => ['required', 'integer', Rule::exists('scholarships', 'id')->where('university_id', $this->institutionId())->where('is_active', true)],
            'invoice_number' => ['required', 'string', 'max:40'],
            'note' => 'nullable|string|max:500',
        ]);
        $scholarship = Scholarship::findOrFail($data['scholarship_id']);
        $invoice = Invoice::where('number', $data['invoice_number'])->first();
        if (! $invoice || $invoice->status === 'cancelled') {
            throw ValidationException::withMessages(['invoice_number' => 'No open invoice at this institution has that number.']);
        }
        if (ScholarshipAward::where('scholarship_id', $scholarship->id)->where('invoice_id', $invoice->id)->exists()) {
            throw ValidationException::withMessages(['invoice_number' => 'This scholarship is already applied to that invoice.']);
        }
        $charges = (float) $invoice->items()->where('kind', 'charge')->sum('amount');
        $amount = min($scholarship->amountFor($charges), max(0, $invoice->balance()));
        if ($amount <= 0) {
            throw ValidationException::withMessages(['invoice_number' => 'That invoice has nothing left to discount.']);
        }

        DB::transaction(function () use ($billing, $invoice, $scholarship, $amount, $data, $request) {
            $billing->addAdjustment($invoice, $scholarship->name, $amount, $scholarship->kind, $request->user());
            ScholarshipAward::create([
                'scholarship_id' => $scholarship->id, 'student_id' => $invoice->student_id, 'invoice_id' => $invoice->id,
                'amount' => $amount, 'awarded_by' => $request->user()->id, 'note' => $data['note'] ?? null,
            ]);
        });
        ActivityLog::log('finance.scholarship_awarded', "{$scholarship->name} ({$amount}) applied to {$invoice->number}", ['entity_type' => Invoice::class, 'entity_id' => $invoice->id]);

        return back()->with('success', number_format($amount, 2) . " credited to invoice {$invoice->number}.");
    }
}
