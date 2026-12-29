<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeBand extends Model
{
    protected $fillable = ['grading_scale_id', 'grade', 'min_score', 'max_score', 'points', 'remark'];

    protected $casts = ['min_score' => 'float', 'max_score' => 'float', 'points' => 'float'];

    public function scale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }
}
