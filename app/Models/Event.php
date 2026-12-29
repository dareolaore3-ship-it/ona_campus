<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    use BelongsToInstitution;

    public const AUDIENCES = [
        'all' => 'Everyone at the institution',
        'students' => 'Students',
        'parents' => 'Parents and guardians',
        'staff' => 'Staff',
        'alumni' => 'Alumni and community members',
    ];

    protected $fillable = [
        'university_id', 'created_by', 'title', 'description', 'venue',
        'starts_at', 'ends_at', 'audience', 'is_public', 'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_public' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('starts_at', '>=', now()->startOfDay())->orWhere('ends_at', '>=', now()));
    }

    /** Audiences a given user belongs to. */
    public static function audiencesFor(User $user): array
    {
        return match (true) {
            $user->isStudent() => ['all', 'students'],
            $user->isParent() => ['all', 'parents'],
            $user->isLecturer(), $user->hasAnyRole([Role::HOD, Role::FACULTY_OFFICER, Role::DEPARTMENT_OFFICER]) => ['all', 'staff'],
            $user->hasRole(Role::COMMUNITY_USER) => ['all', 'alumni'],
            default => array_keys(self::AUDIENCES),
        };
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->whereIn('audience', self::audiencesFor($user));
    }
}
