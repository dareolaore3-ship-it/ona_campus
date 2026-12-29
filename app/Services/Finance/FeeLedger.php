<?php

namespace App\Services\Finance;

use App\Models\ActivityLog;
use App\Models\FeePayment;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The single fee ledger read by every page and report (student payment history,
 * parent fees, admin payments, finance overview, academic report PDFs).
 *
 * Invoices are authoritative; only VERIFIED invoice payments reduce a balance.
 * Cancelled invoices are excluded from every total.
 */
class FeeLedger
{
    /** Non-cancelled invoices for the given students (tenant scope applies on top). */
    public function invoicesFor(iterable $studentIds): Builder
    {
        return Invoice::query()->whereIn('student_id', collect($studentIds)->all())->whereNull('cancelled_at');
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return array{total_due: float, total_paid: float, total_balance: float, balance: float, total_pending: float, total_overdue: float, overdue_count: int, pending_count: int}
     */
    public function summarize(Collection $invoices): array
    {
        $invoices = $invoices->filter(fn (Invoice $i) => $i->cancelled_at === null);
        $due = round((float) $invoices->sum(fn ($i) => (float) $i->total), 2);
        $paid = round((float) $invoices->sum(fn ($i) => (float) $i->amount_paid), 2);
        $balance = round((float) $invoices->sum(fn (Invoice $i) => $i->balance()), 2);
        $overdue = $invoices->filter(fn (Invoice $i) => $i->displayStatus() === 'overdue');

        return [
            'total_due' => $due,
            'total_paid' => $paid,
            'total_balance' => $balance,
            'balance' => $balance,
            'total_pending' => round((float) $invoices->reject(fn (Invoice $i) => $i->displayStatus() === 'overdue')->sum(fn (Invoice $i) => $i->balance()), 2),
            'total_overdue' => round((float) $overdue->sum(fn (Invoice $i) => $i->balance()), 2),
            'overdue_count' => $overdue->count(),
            'pending_count' => $invoices->filter(fn (Invoice $i) => $i->displayStatus() === 'pending')->count(),
        ];
    }

    /** Apply the admin "Recorded payments" filters (status is the display status). */
    public function filter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['student_id'])) {
            $query->where('student_id', (int) $filters['student_id']);
        }
        if (! empty($filters['academic_year'])) {
            $query->where('academic_year', $filters['academic_year']);
        }
        if (! empty($filters['type'])) {
            $query->where('fee_type', $filters['type']);
        }
        if (! empty($filters['status'])) {
            $today = now()->toDateString();
            match ($filters['status']) {
                'paid' => $query->where('status', 'paid'),
                'partial' => $query->where('status', 'partial')->where(fn ($q) => $q->whereNull('due_date')->orWhere('due_date', '>=', $today)),
                'pending' => $query->where('status', 'unpaid')->where(fn ($q) => $q->whereNull('due_date')->orWhere('due_date', '>=', $today)),
                'overdue' => $query->whereIn('status', ['unpaid', 'partial'])->whereNotNull('due_date')->where('due_date', '<', $today),
                default => null,
            };
        }

        return $query;
    }

    /**
     * Record a fee taken outside the portal (bank teller, POS, cash) straight onto the
     * invoice ledger: one invoice for the fee, and a verified payment for what was paid.
     */
    public function recordManual(Student $student, array $data, User $by): Invoice
    {
        $amount = round((float) $data['amount'], 2);
        $paid = round((float) ($data['paid_amount'] ?? 0), 2);
        if ($paid > $amount) {
            throw ValidationException::withMessages(['paid_amount' => 'Amount paid cannot exceed the fee amount.']);
        }
        $reference = $data['reference_number'] ?? null;
        if ($reference && $this->referenceTaken($student->university_id, $reference)) {
            throw ValidationException::withMessages(['reference_number' => 'This reference has already been used.']);
        }
        $reference ??= $this->nextReference($student->university_id);

        return DB::transaction(function () use ($student, $data, $by, $amount, $paid, $reference) {
            $invoice = Invoice::create([
                'university_id' => $student->university_id,
                'student_id' => $student->id,
                'number' => $reference,
                'academic_year' => $data['academic_year'],
                'semester' => $data['semester'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'created_by' => $by->id,
                'fee_type' => $data['type'] ?? null,
                'source' => 'manual',
            ]);
            $invoice->items()->create([
                'description' => ($data['description'] ?? null) ?: ucfirst((string) ($data['type'] ?? 'fee')) . ' fee',
                'kind' => 'charge',
                'amount' => $amount,
            ]);
            if ($paid > 0) {
                $invoice->payments()->create([
                    'university_id' => $student->university_id,
                    'submitted_by' => $by->id,
                    'amount' => $paid,
                    'method' => $this->method($data['payment_method'] ?? null),
                    'reference' => $reference,
                    'paid_on' => $data['paid_date'] ?? now()->toDateString(),
                    'status' => 'verified',
                    'verified_by' => $by->id,
                    'verified_at' => now(),
                    'receipt_number' => $this->nextReceipt(),
                    'review_note' => 'Recorded by the bursary' . (! empty($data['payment_method']) ? " (method: {$data['payment_method']})" : '') . '.',
                ]);
            }
            $invoice->recalculate();
            ActivityLog::log('finance.fee_recorded', "Fee {$invoice->number} of {$amount} recorded for student #{$student->id} (paid {$paid})", ['entity_type' => Invoice::class, 'entity_id' => $invoice->id]);

            return $invoice;
        });
    }

    public function referenceTaken(int $universityId, string $reference): bool
    {
        return Invoice::withoutGlobalScope('institution')->where('number', $reference)->exists()
            || FeePayment::withoutGlobalScope('institution')->where('university_id', $universityId)->where('reference', $reference)->exists();
    }

    private function nextReference(int $universityId): string
    {
        $year = now()->year;
        $n = Invoice::withoutGlobalScope('institution')->where('number', 'like', "PAY-{$year}-%")->count() + 1;
        do {
            $reference = sprintf('PAY-%d-%06d', $year, $n++);
        } while ($this->referenceTaken($universityId, $reference));

        return $reference;
    }

    private function nextReceipt(): string
    {
        do {
            $number = sprintf('RCT-%d-%s', now()->year, Str::upper(Str::random(8)));
        } while (FeePayment::withoutGlobalScope('institution')->where('receipt_number', $number)->exists());

        return $number;
    }

    private function method(?string $raw): string
    {
        if ($raw && array_key_exists($raw, FeePayment::METHODS)) {
            return $raw;
        }
        $value = strtolower((string) $raw);

        return match (true) {
            str_contains($value, 'transfer') => 'bank_transfer',
            str_contains($value, 'teller'), str_contains($value, 'deposit') => 'bank_deposit',
            str_contains($value, 'pos') => 'pos',
            str_contains($value, 'cash') => 'cash',
            default => 'other',
        };
    }
}
