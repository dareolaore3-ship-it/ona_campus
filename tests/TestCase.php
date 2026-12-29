<?php

namespace Tests;

use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use App\Services\Finance\FeeLedger;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Put a fee on the single fee ledger (invoice + verified payment) from the field names the
     * old recorded-payments ledger used, so tests read like the records they describe.
     */
    protected function recordFee(array $fields): Invoice
    {
        $student = Student::withoutGlobalScopes()->findOrFail($fields['student_id']);
        $by = User::where('university_id', $student->university_id)->whereHas('role', fn ($q) => $q->where('slug', 'university-admin'))->first() ?? $student->user;

        return app(FeeLedger::class)->recordManual($student, [
            'reference_number' => $fields['reference_number'] ?? $fields['transaction_id'] ?? null,
            'type' => $fields['type'] ?? 'tuition',
            'amount' => $fields['amount'],
            'paid_amount' => $fields['paid_amount'] ?? 0,
            'semester' => $fields['semester'] ?? null,
            'academic_year' => $fields['academic_year'] ?? '2026-2027',
            'due_date' => isset($fields['due_date']) ? \Illuminate\Support\Carbon::parse($fields['due_date'])->toDateString() : null,
            'paid_date' => isset($fields['paid_date']) ? \Illuminate\Support\Carbon::parse($fields['paid_date'])->toDateString() : null,
            'payment_method' => $fields['payment_method'] ?? null,
            'description' => $fields['description'] ?? null,
        ], $by);
    }
}
