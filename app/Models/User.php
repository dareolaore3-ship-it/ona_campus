<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;


class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'role_id',
        'university_id',
        'department_id',
        'faculty_id',
        'name',
        'email',
        'password',
        'phone',
        'address',
        'avatar',
        'gender',
        'date_of_birth',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'date_of_birth' => 'date',
        'is_active' => 'boolean',
        'privacy_accepted_at' => 'datetime',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function lecturer(): HasOne
    {
        return $this->hasOne(Lecturer::class);
    }

    public function parent(): HasOne
    {
        return $this->hasOne(ParentModel::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function sentNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'sender_id');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function aiInsights(): HasMany
    {
        return $this->hasMany(AiInsight::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->slug === Role::SUPER_ADMIN;
    }

    public function isUniversityAdmin(): bool
    {
        return $this->role?->slug === Role::UNIVERSITY_ADMIN;
    }

    public function isLecturer(): bool
    {
        return $this->role?->slug === Role::LECTURER;
    }

    public function isStudent(): bool
    {
        return $this->role?->slug === Role::STUDENT;
    }

    public function isParent(): bool
    {
        return $this->role?->slug === Role::PARENT;
    }

    public function hasRole(string $role): bool
    {
        return $this->role?->slug === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role?->slug, $roles);
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role?->slug) {
            Role::SUPER_ADMIN => 'superadmin.dashboard',
            Role::UNIVERSITY_ADMIN => 'universityadmin.dashboard',
            Role::PARENT => 'parent.dashboard',
            Role::STUDENT => 'student.dashboard',
            Role::LECTURER => 'lecturer.dashboard',
            Role::HOD => 'hod.dashboard',
            Role::FACULTY_OFFICER => 'faculty.officer.dashboard',
            Role::DEPARTMENT_OFFICER => 'department.officer.dashboard',
            Role::COMMUNITY_USER => 'community.dashboard',
            Role::BURSAR => 'finance.index',
            Role::REGISTRAR => 'registry.dashboard',
            default => 'dashboard',
        };
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByRole($query, string $roleSlug)
    {
        return $query->whereHas('role', function ($q) use ($roleSlug) {
            $q->where('slug', $roleSlug);
        });
    }

    public function scopeByUniversity($query, int $universityId)
    {
        return $query->where('university_id', $universityId);
    }

    public function getUnreadNotificationsCount(): int
    {
        return $this->notifications()->where('is_read', false)->count();
    }

    public function getAvatarUrl(): string
    {
        return $this->avatar 
            ? asset('storage/' . $this->avatar) 
            : asset('images/avatar-placeholder.svg'); // no third-party avatar service: avoids leaking names to an external host
    }

    public function getFullName(): string
    {
        return $this->name;
    }

    public function getInitials(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= strtoupper(substr($word, 0, 1));
        }
        return $initials;
    }

    /**
     * Record an audit entry for this user. (The second argument was previously
     * declared as the entity type while every caller passed a description.)
     */
    public function logActivity(string $action, ?string $description = null, ?string $entityType = null, ?int $entityId = null, array $oldValues = [], array $newValues = []): void
    {
        ActivityLog::create([
            'user_id' => $this->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
