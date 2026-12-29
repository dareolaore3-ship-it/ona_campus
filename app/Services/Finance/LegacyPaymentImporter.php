<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Maps rows of the archived "recorded payments" ledger (table `legacy_payments`,
 * formerly `payments`) onto the authoritative invoice ledger.
 *
 * For each legacy row:
 *  - if an invoice payment already carries the same reference for the same student
 *    and amount, the legacy row is ATTACHED to it (no duplicate money is created);
 *  - otherwise a dedicated "legacy" invoice is created with one charge line for the
 *    legacy fee amount, plus one verified invoice payment for the amount that was
 *    recorded as paid (none when nothing was paid).
 *
 * Amounts, dates, references, method, verifier (when the legacy metadata named one),
 * status and the original row are preserved: the original id is kept in
 * `legacy_payment_id` and the full original row in `invoices.legacy_snapshot`.
 *
 * Uses the query builder only (no Eloquent models, no events, no notifications) so the
 * migration that calls it keeps working if models change later. Idempotent: rows that
 * were already imported are skipped.
 */
class LegacyPaymentImporter
{
    public const TABLE = 'legacy_payments';

    /** @return array{imported:int, attached:int, skipped:int, unmapped:int} */
    public function importAll(): array
    {
        $stats = ['imported' => 0, 'attached' => 0, 'skipped' => 0, 'unmapped' => 0];
        DB::table(self::TABLE)->orderBy('id')->chunkById(200, function ($rows) use (&$stats) {
            foreach ($rows as $row) {
                $stats[$this->importRow($row)]++;
            }
        });

        return $stats;
    }

    /** @return string one of imported|attached|skipped|unmapped */
    public function importRow(object $row): string
    {
        $alreadyInvoice = DB::table('invoices')->where('legacy_payment_id', $row->id)->exists();
        $alreadyPayment = DB::table('fee_payments')->where('legacy_payment_id', $row->id)->exists();
        if ($alreadyInvoice || $alreadyPayment) {
            return 'skipped';
        }

        $student = DB::table('students')->where('id', $row->student_id)->first();
        $universityId = $student?->university_id
            ?? ($student ? DB::table('users')->where('id', $student->user_id)->value('university_id') : null);
        if (! $student || ! $universityId) {
            Log::warning('Legacy payment could not be mapped to an institution and was left in the archive.', ['legacy_payment_id' => $row->id]);

            return 'unmapped';
        }

        $paid = round((float) $row->paid_amount, 2);
        $amount = round((float) $row->amount, 2);
        $reference = trim((string) ($row->reference_number ?: $row->transaction_id));
        $meta = $this->decode($row->metadata ?? null);

        return DB::transaction(function () use ($row, $student, $universityId, $paid, $amount, $reference, $meta) {
            // Attach: the same money was already entered on the invoice ledger.
            $existing = DB::table('fee_payments')
                ->join('invoices', 'invoices.id', '=', 'fee_payments.invoice_id')
                ->where('fee_payments.university_id', $universityId)
                ->where('fee_payments.reference', $reference)
                ->whereNull('fee_payments.legacy_payment_id')
                ->select('fee_payments.id', 'fee_payments.amount', 'invoices.student_id', 'invoices.id as invoice_id')
                ->first();
            if ($existing && (int) $existing->student_id === (int) $student->id && abs((float) $existing->amount - $paid) < 0.005) {
                DB::table('fee_payments')->where('id', $existing->id)->update(['legacy_payment_id' => $row->id]);
                DB::table(self::TABLE)->where('id', $row->id)->update(['migrated_invoice_id' => $existing->invoice_id, 'migrated_fee_payment_id' => $existing->id]);

                return 'attached';
            }

            $createdAt = $row->created_at ?? now();
            $updatedAt = $row->updated_at ?? $createdAt;
            $snapshot = (array) $row;
            unset($snapshot['migrated_invoice_id'], $snapshot['migrated_fee_payment_id'], $snapshot['archived_at']);

            $invoiceId = DB::table('invoices')->insertGetId([
                'university_id' => $universityId,
                'student_id' => $student->id,
                'number' => $this->uniqueInvoiceNumber($row->id),
                'academic_year' => substr((string) ($row->academic_year ?: 'legacy'), 0, 9),
                'semester' => $row->semester !== null && $row->semester !== '' ? substr((string) $row->semester, 0, 1) : null,
                'total' => 0,
                'amount_paid' => 0,
                'status' => 'unpaid',
                'due_date' => $row->due_date,
                'created_by' => null,
                'fee_type' => $row->type,
                'source' => 'legacy',
                'legacy_payment_id' => $row->id,
                'legacy_snapshot' => json_encode($snapshot),
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ]);

            DB::table('invoice_items')->insert([
                'invoice_id' => $invoiceId,
                'fee_category_id' => null,
                'description' => $row->description ?: (ucfirst((string) $row->type) . ' fee'),
                'kind' => 'charge',
                'amount' => $amount,
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ]);

            if ($row->status === 'waived' && $amount - $paid > 0) {
                DB::table('invoice_items')->insert([
                    'invoice_id' => $invoiceId, 'fee_category_id' => null, 'description' => 'Waived (recorded on the previous ledger)',
                    'kind' => 'waiver', 'amount' => -round($amount - $paid, 2), 'created_at' => $createdAt, 'updated_at' => $updatedAt,
                ]);
            }

            $paymentId = null;
            if ($paid > 0) {
                $paymentId = DB::table('fee_payments')->insertGetId([
                    'university_id' => $universityId,
                    'invoice_id' => $invoiceId,
                    'submitted_by' => null,
                    'amount' => $paid,
                    'method' => $this->method($row->payment_method),
                    'reference' => $this->uniqueReference($universityId, $reference, $row->id),
                    'paid_on' => $row->paid_date ?: substr((string) $createdAt, 0, 10),
                    'evidence_path' => null,
                    'status' => $row->status === 'refunded' ? 'refunded' : 'verified',
                    'verified_by' => $this->verifier($meta),
                    'verified_at' => $row->paid_date ?: $createdAt,
                    'receipt_number' => $row->status === 'refunded' ? null : $this->uniqueReceipt($row->id),
                    'review_note' => 'Imported from the previous recorded-payments ledger' . ($row->payment_method ? " (method: {$row->payment_method})" : '') . '.',
                    'legacy_payment_id' => $row->id,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);
            }

            $this->recalculate($invoiceId);
            DB::table(self::TABLE)->where('id', $row->id)->update(['migrated_invoice_id' => $invoiceId, 'migrated_fee_payment_id' => $paymentId]);

            return 'imported';
        });
    }

    /** Remove everything importAll() created and detach attached payments. */
    public function revertAll(): void
    {
        $foreign = DB::table('fee_payments')
            ->join('invoices', 'invoices.id', '=', 'fee_payments.invoice_id')
            ->where('invoices.source', 'legacy')
            ->whereNull('fee_payments.legacy_payment_id')
            ->count();
        if ($foreign > 0) {
            throw new \RuntimeException("Refusing to roll back the fee-ledger consolidation: {$foreign} payment(s) were recorded against imported legacy invoices after the upgrade and would be lost.");
        }

        DB::transaction(function () {
            $invoiceIds = DB::table('invoices')->where('source', 'legacy')->pluck('id');
            foreach ($invoiceIds->chunk(500) as $chunk) {
                DB::table('fee_payments')->whereIn('invoice_id', $chunk)->delete();
                DB::table('invoice_items')->whereIn('invoice_id', $chunk)->delete();
                DB::table('invoices')->whereIn('id', $chunk)->delete();
            }
            DB::table('fee_payments')->whereNotNull('legacy_payment_id')->update(['legacy_payment_id' => null]);
        });
    }

    private function recalculate(int $invoiceId): void
    {
        $total = max(0, round((float) DB::table('invoice_items')->where('invoice_id', $invoiceId)->sum('amount'), 2));
        $paid = round((float) DB::table('fee_payments')->where('invoice_id', $invoiceId)->where('status', 'verified')->sum('amount'), 2);
        $status = $total > 0 && $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : ($total <= 0 ? 'paid' : 'unpaid'));
        DB::table('invoices')->where('id', $invoiceId)->update(['total' => $total, 'amount_paid' => $paid, 'status' => $status]);
    }

    private function method(?string $raw): string
    {
        $value = strtolower((string) $raw);

        return match (true) {
            str_contains($value, 'transfer') => 'bank_transfer',
            str_contains($value, 'teller'), str_contains($value, 'deposit') => 'bank_deposit',
            str_contains($value, 'pos') => 'pos',
            str_contains($value, 'cash') => 'cash',
            default => 'other',
        };
    }

    private function verifier(array $meta): ?int
    {
        $id = $meta['verified_by'] ?? $meta['recorded_by'] ?? null;

        return is_numeric($id) && DB::table('users')->where('id', (int) $id)->exists() ? (int) $id : null;
    }

    private function decode(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $decoded = is_string($value) ? json_decode($value, true) : null;

        return is_array($decoded) ? $decoded : [];
    }

    private function uniqueInvoiceNumber(int $legacyId): string
    {
        $base = sprintf('LEG-%06d', $legacyId);
        $number = $base;
        $n = 1;
        while (DB::table('invoices')->where('number', $number)->exists()) {
            $number = $base . '-' . $n++;
        }

        return $number;
    }

    private function uniqueReference(int $universityId, string $reference, int $legacyId): string
    {
        $reference = substr($reference !== '' ? $reference : "LEGACY-{$legacyId}", 0, 100);
        if (! DB::table('fee_payments')->where('university_id', $universityId)->where('reference', $reference)->exists()) {
            return $reference;
        }

        return substr($reference, 0, 80) . "-LEGACY-{$legacyId}";
    }

    private function uniqueReceipt(int $legacyId): string
    {
        $base = sprintf('LEG-RCT-%06d', $legacyId);
        $number = $base;
        $n = 1;
        while (DB::table('fee_payments')->where('receipt_number', $number)->exists() || DB::table('invoices')->where('number', $number)->exists()) {
            $number = $base . '-' . $n++;
        }

        return $number;
    }
}
