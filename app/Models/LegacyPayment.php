<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ARCHIVED, READ-ONLY. The older "recorded payments" ledger, kept for audit after every
 * row was mapped onto the invoice ledger (see LegacyPaymentImporter). Invoices and
 * FeePayment are the only fee ledger the application reads or writes.
 */
class LegacyPayment extends Model
{
    protected $table = 'legacy_payments';

    protected static function booted(): void
    {
        $deny = function () {
            throw new \LogicException('The legacy recorded-payments ledger is archived and read-only. Record fees on invoices instead.');
        };
        static::creating($deny);
        static::updating($deny);
        static::deleting($deny);
    }

    public function migratedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'migrated_invoice_id');
    }

    protected $fillable = [
        'student_id',
        'parent_id',
        'transaction_id',
        'type',
        'amount',
        'paid_amount',
        'balance',
        'status',
        'semester',
        'academic_year',
        'due_date',
        'paid_date',
        'payment_method',
        'reference_number',
        'description',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'date',
        'metadata' => 'json',
        'archived_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ParentModel::class, 'parent_id');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year);
    }

    public function getStatusColor(): string
    {
        return match($this->status) {
            'paid' => 'success',
            'partial' => 'warning',
            'pending' => 'info',
            'overdue' => 'danger',
            'waived' => 'secondary',
            'refunded' => 'secondary',
            default => 'secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'partial' => 'Partially Paid',
            'paid' => 'Paid',
            'pending' => 'Pending',
            'overdue' => 'Overdue',
            default => ucfirst($this->status),
        };
    }

    public function getBalanceAttribute($value): float
    {
        return max(0, (float) $value);
    }

    public function isFullyPaid(): bool
    {
        return $this->status === 'paid' || $this->paid_amount >= $this->amount;
    }

    public function calculation(): array
    {
        return app(\App\Services\PaymentCalculationService::class)->calculate(
            (float) $this->amount,
            (float) $this->paid_amount,
            $this->due_date,
        );
    }

    public function isOverdue(): bool
    {
        return $this->calculation()['status'] === 'overdue';
    }

    public function getPercentagePaid(): float
    {
        if ($this->amount <= 0) return 0;
        return round(($this->paid_amount / $this->amount) * 100, 1);
    }
}
