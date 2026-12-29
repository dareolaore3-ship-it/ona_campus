<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'student_id', 'number', 'academic_year', 'semester', 'total', 'amount_paid', 'status', 'due_date', 'created_by', 'cancelled_at'];

    protected $casts = ['total' => 'decimal:2', 'amount_paid' => 'decimal:2', 'due_date' => 'date', 'cancelled_at' => 'datetime'];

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
