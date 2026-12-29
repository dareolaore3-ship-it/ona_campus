<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionApplication extends Model
{
    use BelongsToInstitution;

    public const STATUSES = ['submitted' => 'Submitted', 'under_review' => 'Under review', 'admitted' => 'Admitted', 'rejected' => 'Not admitted', 'enrolled' => 'Enrolled', 'withdrawn' => 'Withdrawn'];

    /** Allowed transitions; anything else is refused. */
    public const TRANSITIONS = [
        'submitted' => ['under_review', 'admitted', 'rejected', 'withdrawn'],
        'under_review' => ['admitted', 'rejected', 'withdrawn'],
        'admitted' => ['enrolled', 'withdrawn'],
        'rejected' => ['under_review'],
        'enrolled' => [],
        'withdrawn' => [],
    ];

    protected $fillable = ['university_id', 'programme_id', 'reference', 'first_name', 'last_name', 'email', 'phone', 'date_of_birth', 'previous_school', 'statement', 'guardian_name', 'guardian_phone', 'academic_year', 'status', 'reviewed_by', 'decided_at', 'decision_note', 'student_id', 'consent_at'];

    protected $casts = ['date_of_birth' => 'date', 'decided_at' => 'datetime', 'consent_at' => 'datetime'];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(ApplicationStatusChange::class)->latest('id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }
}
