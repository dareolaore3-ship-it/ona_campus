<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CalendarEntry extends Model
{
    use BelongsToInstitution;

    public const CATEGORIES = [
        'academic' => 'Academic',
        'registration' => 'Registration period',
        'examination' => 'Examination period',
        'deadline' => 'Deadline',
        'holiday' => 'Holiday / break',
        'event' => 'Event',
    ];

    /** Who sees an entry inside the portal. Public visibility on the website is separate (is_public). */
    public const AUDIENCES = ['everyone' => 'Everyone', 'students' => 'Students (and their parents)', 'staff' => 'Staff only', 'parents' => 'Parents and guardians'];

    protected $fillable = ['university_id', 'academic_term_id', 'title', 'description', 'category', 'audience', 'starts_on', 'ends_on', 'is_public'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_public' => 'boolean'];

    public function term(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    /** Entries a user of this role may see. Administrators and officers see everything. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        $audiences = match (true) {
            $user->isStudent() => ['everyone', 'students'],
            $user->isParent() => ['everyone', 'students', 'parents'],
            $user->isLecturer() => ['everyone', 'staff'],
            default => array_keys(self::AUDIENCES),
        };

        return $q->whereIn('audience', $audiences);
    }
}
