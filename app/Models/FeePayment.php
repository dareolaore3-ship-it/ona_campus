<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeePayment extends Model
{
    use BelongsToInstitution;

    public const METHODS = ['bank_transfer' => 'Bank transfer', 'bank_deposit' => 'Bank deposit', 'pos' => 'POS', 'cash' => 'Cash at bursary', 'other' => 'Other'];

    protected $fillable = ['university_id', 'invoice_id', 'submitted_by', 'amount', 'method', 'reference', 'paid_on', 'evidence_path', 'status', 'verified_by', 'verified_at', 'receipt_number', 'review_note', 'legacy_payment_id'];

    protected $casts = ['amount' => 'decimal:2', 'paid_on' => 'date', 'verified_at' => 'datetime'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
