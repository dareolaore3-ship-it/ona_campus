<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Audit of an "email me this report" attempt. Status: sent | failed | not_configured. */
class ReportDelivery extends Model
{
    public const SENT = 'sent';
    public const FAILED = 'failed';
    public const NOT_CONFIGURED = 'not_configured';

    protected $fillable = ['university_id', 'user_id', 'student_id', 'report', 'recipient', 'academic_year', 'semester', 'status', 'error'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
