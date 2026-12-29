<?php

namespace App\Services\Finance;

use App\Models\ActivityLog;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\ParentChildLink;
use App\Models\Student;
use App\Models\User;
use App\Services\Notifications\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Invoices and manually verified payments.
 *
 * No payment gateway is connected. A payment submitted by a student or parent
 * (bank transfer, deposit, POS) stays "pending" and does NOT reduce the balance
 * until a finance officer verifies it against the institution's bank records.
 */
class BillingService
{
    public function __construct(private readonly Notifier $notifier)
    {
    }

    /** Create (or return the existing) invoice for a student from the applicable fee structures. */
    public function invoiceStudent(Student $student, string $academicYear, ?string $semester, User $by, array $discounts = []): ?Invoice
    {
        $existing = Invoice::where('student_id', $student->id)->where('academic_year', $academicYear)->where('semester', $semester)->whereNull('cancelled_at')->first();
        if ($existing) {
            return $existing;
        }
        $structures = FeeStructure::with('category')->where('university_id', $student->university_id)
            ->where('academic_year', $academicYear)
            ->where(fn ($q) => $q->whereNull('semester')->orWhere('semester', $semester))
            ->get()->filter(fn ($s) => $s->appliesTo($student));
        if ($structures->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($student, $academicYear, $semester, $by, $structures, $discounts) {
            $invoice = Invoice::create([
                'university_id' => $student->university_id,
                'student_id' => $student->id,
                'number' => $this->nextNumber('INV', $student->university_id),
                'academic_year' => $academicYear,
                'semester' => $semester,
                'due_date' => $structures->min('due_date'),
                'created_by' => $by->id,
            ]);
            foreach ($structures as $structure) {
                $invoice->items()->create(['fee_category_id' => $structure->fee_category_id, 'description' => $structure->category->name, 'kind' => 'charge', 'amount' => $structure->amount]);
            }
            foreach ($discounts as $discount) {
                $invoice->items()->create(['description' => $discount['description'], 'kind' => $discount['kind'] ?? 'discount', 'amount' => -abs((float) $discount['amount'])]);
            }
            $invoice->recalculate();
            ActivityLog::log('finance.invoice_created', "Invoice {$invoice->number} created for student #{$student->id}", ['entity_type' => Invoice::class, 'entity_id' => $invoice->id]);
            $this->notifyStudentAndGuardians($student, 'New fee invoice', "Invoice {$invoice->number} for {$academicYear} has been issued.", "invoice-created:{$invoice->id}");

            return $invoice;
        });
    }

    public function addAdjustment(Invoice $invoice, string $description, float $amount, string $kind, User $by): void
    {
        if (! in_array($kind, ['discount', 'scholarship', 'charge'], true)) {
            throw ValidationException::withMessages(['kind' => 'Unknown adjustment type.']);
        }
        $value = $kind === 'charge' ? abs($amount) : -abs($amount);
        $invoice->items()->create(['description' => $description, 'kind' => $kind, 'amount' => $value]);
        $invoice->recalculate();
        ActivityLog::log('finance.invoice_adjusted', "{$kind} of {$amount} on {$invoice->number}: {$description}", ['entity_type' => Invoice::class, 'entity_id' => $invoice->id, 'severity' => 'warning']);
    }

    public function submitPayment(Invoice $invoice, array $data, User $by, ?string $evidencePath = null): FeePayment
    {
        if ($invoice->status === 'cancelled') {
            throw ValidationException::withMessages(['amount' => 'This invoice was cancelled.']);
        }
        $pending = (float) $invoice->payments()->where('status', 'pending')->sum('amount');
        if ((float) $data['amount'] > $invoice->balance() - $pending + 0.001) {
            throw ValidationException::withMessages(['amount' => 'The amount is more than the outstanding balance (including payments awaiting verification).']);
        }
        if (FeePayment::withoutGlobalScope('institution')->where('university_id', $invoice->university_id)->where('reference', $data['reference'])->exists()) {
            throw ValidationException::withMessages(['reference' => 'This payment reference has already been submitted.']);
        }

        $payment = $invoice->payments()->create([
            'university_id' => $invoice->university_id,
            'submitted_by' => $by->id,
            'amount' => $data['amount'],
            'method' => $data['method'],
            'reference' => $data['reference'],
            'paid_on' => $data['paid_on'],
            'evidence_path' => $evidencePath,
            'status' => 'pending',
        ]);
        ActivityLog::log('finance.payment_submitted', "Payment {$payment->reference} of {$payment->amount} submitted for {$invoice->number}", ['entity_type' => FeePayment::class, 'entity_id' => $payment->id]);

        return $payment;
    }

    public function verify(FeePayment $payment, User $by, bool $accept, ?string $note = null): void
    {
        if ($payment->status !== 'pending') {
            throw ValidationException::withMessages(['payment' => 'This payment has already been reviewed.']);
        }
        if ($payment->submitted_by === $by->id && $payment->submitted_by !== null && ! $by->isUniversityAdmin()) {
            throw ValidationException::withMessages(['payment' => 'You cannot verify a payment you recorded yourself.']);
        }
        DB::transaction(function () use ($payment, $by, $accept, $note) {
            $payment->update([
                'status' => $accept ? 'verified' : 'rejected',
                'verified_by' => $by->id,
                'verified_at' => now(),
                'review_note' => $note,
                'receipt_number' => $accept ? $this->nextNumber('RCT', $payment->university_id) : null,
            ]);
            $payment->invoice->recalculate();
        });
        ActivityLog::log($accept ? 'finance.payment_verified' : 'finance.payment_rejected', "Payment {$payment->reference} " . ($accept ? 'verified' : 'rejected') . ($note ? ": {$note}" : ''), ['entity_type' => FeePayment::class, 'entity_id' => $payment->id, 'severity' => 'warning']);
        $student = $payment->invoice->student;
        $this->notifyStudentAndGuardians($student,
            $accept ? 'Payment verified' : 'Payment could not be verified',
            $accept ? "Your payment {$payment->reference} was verified. Receipt {$payment->receipt_number}." : "Payment {$payment->reference} could not be verified" . ($note ? ": {$note}" : '.'),
            "payment-reviewed:{$payment->id}");
    }

    public function cancel(Invoice $invoice, User $by, string $reason): void
    {
        if ($invoice->payments()->where('status', 'verified')->exists()) {
            throw ValidationException::withMessages(['invoice' => 'An invoice with verified payments cannot be cancelled. Add an adjustment instead.']);
        }
        $invoice->update(['cancelled_at' => now()]);
        $invoice->recalculate();
        ActivityLog::log('finance.invoice_cancelled', "Invoice {$invoice->number} cancelled: {$reason}", ['entity_type' => Invoice::class, 'entity_id' => $invoice->id, 'severity' => 'warning']);
    }

    private function notifyStudentAndGuardians(Student $student, string $title, string $message, string $key): void
    {
        $this->notifier->send($student->user_id, 'fees', $title, $message, ['url' => route('student.fees'), 'dedupe_key' => $key]);
        $guardians = ParentChildLink::where('student_id', $student->id)->where('status', 'approved')->whereNull('revoked_at')
            ->join('parents', 'parents.id', '=', 'parent_child_links.parent_id')->pluck('parents.user_id');
        foreach ($guardians as $uid) {
            $this->notifier->send($uid, 'fees', $title, $student->user->name . ': ' . $message, ['url' => route('parent.fees'), 'dedupe_key' => $key . ':g']);
        }
    }

    private function nextNumber(string $prefix, int $institutionId): string
    {
        do {
            $number = sprintf('%s-%d-%s', $prefix, now()->year, Str::upper(Str::random(8)));
        } while (Invoice::withoutGlobalScope('institution')->where('number', $number)->exists() || FeePayment::withoutGlobalScope('institution')->where('receipt_number', $number)->exists());

        return $number;
    }
}
