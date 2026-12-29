<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PaymentCalculationService
{
    public function calculate(float $amount, float $paidAmount, CarbonInterface|string|null $dueDate = null): array
    {
        $balance = (float) max(0, $amount - $paidAmount);
        $status = $paidAmount <= 0 ? 'pending' : ($balance <= 0 ? 'paid' : 'partial');

        if ($balance > 0 && $dueDate && now()->isAfter($dueDate)) {
            $status = 'overdue';
        }

        return compact('balance', 'status');
    }

    public function summarize(Collection $payments): array
    {
        $summary = [
            'total_due' => 0.0,
            'total_paid' => 0.0,
            'total_balance' => 0.0,
            'overdue_count' => 0,
            'pending_count' => 0,
        ];

        foreach ($payments as $payment) {
            $calculation = $this->calculate((float) $payment->amount, (float) $payment->paid_amount, $payment->due_date);
            $summary['total_due'] += (float) $payment->amount;
            $summary['total_paid'] += (float) $payment->paid_amount;
            $summary['total_balance'] += $calculation['balance'];
            $summary['overdue_count'] += $calculation['status'] === 'overdue' ? 1 : 0;
            $summary['pending_count'] += $calculation['status'] === 'pending' ? 1 : 0;
        }

        return $summary;
    }
}
