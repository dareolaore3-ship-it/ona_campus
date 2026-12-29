<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\Invoice;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\GpaCalculator;
use App\Services\Academic\GradingService;
use App\Services\Finance\BillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentAcademicsController extends Controller
{
    private function student()
    {
        $student = auth()->user()->student;
        abort_unless($student, 403, 'Student profile not found.');

        return $student->load(['user', 'department', 'programme', 'university']);
    }

    private function transcriptData(GpaCalculator $gpa, GradingService $grading): array
    {
        $student = $this->student();
        $scale = $grading->defaultScale($student->university_id);
        $terms = $gpa->termSummaries($student);
        $cgpa = $gpa->cgpa($student);

        return [
            'student' => $student,
            'terms' => $terms,
            'cgpa' => $cgpa,
            'scale' => $scale,
            'classification' => $gpa->classification($cgpa, $scale?->max_point ?? 5),
            'totalUnits' => array_sum(array_column($terms, 'units')),
            'unitsPassed' => array_sum(array_column($terms, 'units_passed')),
        ];
    }

    public function transcript(GpaCalculator $gpa, GradingService $grading)
    {
        return view('student.transcript', $this->transcriptData($gpa, $grading));
    }

    public function transcriptPdf(GpaCalculator $gpa, GradingService $grading)
    {
        $data = $this->transcriptData($gpa, $grading) + ['generatedAt' => now()];

        return Pdf::loadView('student.transcript-pdf', $data)->download('statement-of-result-' . preg_replace('/[^A-Za-z0-9-]/', '-', $data['student']->student_id) . '.pdf');
    }

    /** "Email me this report": the statement of result PDF to the student's own account email. */
    public function emailTranscript(GpaCalculator $gpa, GradingService $grading, \App\Services\Mail\ReportMailer $mailer)
    {
        $user = auth()->user();
        $recipient = trim((string) $user->email);
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'Your account does not have a valid email address.');
        }
        $data = $this->transcriptData($gpa, $grading) + ['generatedAt' => now()];
        $pdf = Pdf::loadView('student.transcript-pdf', $data)->output();
        $delivery = $mailer->send($user, $recipient, new \App\Mail\StudentStatementMail($data, $pdf), 'student_statement', ['student_id' => $data['student']->id]);
        [$level, $message] = $mailer->message($delivery);
        $back = back()->with($level, $message);
        if ($delivery->status !== \App\Models\ReportDelivery::SENT) {
            $back->with('report_download_url', route('student.transcript.pdf'));
        }

        return $back;
    }

    public function attendanceSummary(AttendanceService $attendance)
    {
        $student = $this->student();
        $courses = $student->courses()->wherePivot('status', 'enrolled')->get()->unique('id');
        $rows = $courses->map(fn ($c) => ['course' => $c, 'summary' => $attendance->summary($student, $c->id)]);

        return view('student.attendance-summary', ['rows' => $rows, 'overall' => $attendance->summary($student), 'threshold' => (float) $student->university->setting('attendance_threshold')]);
    }

    public function fees()
    {
        $student = $this->student();
        $invoices = Invoice::with(['items', 'payments'])->where('student_id', $student->id)->latest()->get();

        return view('portal.fees', ['invoices' => $invoices, 'student' => $student, 'institution' => $student->university, 'submitRoute' => 'student.fees.pay', 'receiptRoute' => 'student.fees.receipt']);
    }

    public function submitPayment(Request $request, Invoice $invoice, BillingService $billing)
    {
        abort_unless($invoice->student_id === $this->student()->id, 404);

        return self::storeSubmittedPayment($request, $invoice, $billing);
    }

    public function receipt(FeePayment $payment)
    {
        abort_unless($payment->invoice->student_id === $this->student()->id && $payment->status === 'verified', 404);

        return self::receiptPdf($payment);
    }

    public static function storeSubmittedPayment(Request $request, Invoice $invoice, BillingService $billing)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:' . implode(',', array_keys(FeePayment::METHODS)),
            'reference' => 'required|string|max:100|regex:/^[A-Za-z0-9\-\/_. ]+$/',
            'paid_on' => 'required|date|before_or_equal:today',
            'evidence' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);
        $path = $request->file('evidence')?->store("payments/{$invoice->university_id}/{$invoice->id}", 'local');
        $billing->submitPayment($invoice, $data, auth()->user(), $path);

        return back()->with('success', 'Payment details submitted. Your balance will update once the bursary verifies the payment.');
    }

    public static function receiptPdf(FeePayment $payment)
    {
        $payment->load(['invoice.student.user', 'invoice.items', 'verifier']);
        $institution = $payment->invoice->student->university;

        return Pdf::loadView('portal.receipt-pdf', ['payment' => $payment, 'institution' => $institution])->download("receipt-{$payment->receipt_number}.pdf");
    }
}
