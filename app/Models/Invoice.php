<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'student_id', 'number', 'academic_year', 'semester', 'total', 'amount_paid', 'status', 'due_date', 'created_by', 'cancelled_at', 'fee_type', 'source', 'legacy_payment_id', 'legacy_snapshot'];

    protected $casts = ['total' => 'decimal:2', 'amount_paid' => 'decimal:2', 'due_date' => 'date', 'cancelled_at' => 'datetime', 'legacy_snapshot' => 'array'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function balance(): float
    {
        return round(max(0, (float) $this->total - (float) $this->amount_paid), 2);
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'paid' && $this->status !== 'cancelled' && $this->due_date && $this->due_date->isPast();
    }

    public function legacyPayment(): BelongsTo
    {
        return $this->belongsTo(LegacyPayment::class, 'legacy_payment_id');
    }

    /** Short name of what the invoice is for, for ledger tables. */
    public function label(): string
    {
        if ($this->fee_type) {
            return ucfirst($this->fee_type);
        }
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $charges = $items->where('kind', 'charge');

        return $charges->count() === 1 ? $charges->first()->description : ($charges->isEmpty() ? 'Fees' : 'Session fees');
    }

    /** paid | partial | pending | overdue | cancelled (and waived/refunded for imported legacy rows). */
    public function displayStatus(): string
    {
        $legacy = $this->legacy_snapshot['status'] ?? null;
        if (in_array($legacy, ['waived', 'refunded'], true)) {
            return $legacy;
        }

        return match (true) {
            $this->status === 'cancelled' => 'cancelled',
            $this->status === 'paid' => 'paid',
            $this->isOverdue() => 'overdue',
            $this->status === 'partial' => 'partial',
            default => 'pending',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->displayStatus()) {
            'partial' => 'Partially Paid',
            default => ucfirst($this->displayStatus()),
        };
    }

    public function statusTone(): string
    {
        return match ($this->displayStatus()) {
            'paid' => 'success',
            'partial' => 'warning',
            'pending' => 'info',
            'overdue' => 'danger',
            default => 'secondary',
        };
    }

    /** Date of the latest verified payment, if any. */
    public function lastPaidOn(): ?\Carbon\CarbonInterface
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        return $payments->where('status', 'verified')->sortByDesc('paid_on')->first()?->paid_on;
    }

    /** The reference people know this charge by: the legacy reference for imported rows, else the invoice number. */
    public function referenceLabel(): string
    {
        return $this->legacy_snapshot['reference_number'] ?? $this->legacy_snapshot['transaction_id'] ?? $this->number;
    }

    /** Recompute totals from line items and VERIFIED payments only. */
    public function recalculate(): void
    {
        $total = (float) $this->items()->sum('amount');
        $paid = (float) $this->payments()->where('status', 'verified')->sum('amount');
        $this->total = max(0, round($total, 2));
        $this->amount_paid = round($paid, 2);
        if ($this->cancelled_at) {
            $this->status = 'cancelled';
        } elseif ($this->total > 0 && $paid >= $this->total) {
            $this->status = 'paid';
        } elseif ($paid > 0) {
            $this->status = 'partial';
        } else {
            $this->status = $this->total <= 0 ? 'paid' : 'unpaid';
        }
        $this->save();
    }
}
