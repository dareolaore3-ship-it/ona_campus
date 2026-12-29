<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultCorrection extends Model
{
    protected $fillable = ['result_id', 'requested_by', 'old_values', 'new_values', 'reason', 'status', 'decided_by', 'decided_at', 'decision_note'];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'decided_at' => 'datetime'];

    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
