<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class University extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'address',
        'city',
        'state',
        'country',
        'phone',
        'email',
        'website',
        'logo',
        'status',
        'admin_id',
        'type',
        'slug',
        'tagline',
        'brand_color',
        'parent_access_policy',
        'public_profile_enabled',
    ];

    public const TYPES = [
        'university' => 'University',
        'polytechnic' => 'Polytechnic',
        'college_of_education' => 'College of Education',
        'secondary_school' => 'Secondary School',
        'primary_school' => 'Primary School',
    ];

    public const PARENT_ACCESS_POLICIES = [
        'student_consent' => 'Parents see records only after the student approves (recommended for adult learners)',
        'disabled' => 'Parent access is switched off for this institution',
    ];

    protected $casts = [
        'status' => 'string',
        'public_profile_enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $institution): void {
            $institution->type ??= 'university';
            $institution->parent_access_policy ??= 'student_consent';

            if (blank($institution->slug)) {
                $base = \Illuminate\Support\Str::slug($institution->code ?: $institution->name) ?: 'institution';
                $slug = $base;
                $i = 2;
                while (static::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $institution->slug = $slug;
            }
        });
    }

    public function allowsParentAccess(): bool
    {
        return ($this->parent_access_policy ?? 'student_consent') !== 'disabled';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type ?? 'university'] ?? 'Institution';
    }

    /** Whether this institution uses school-style (teacher/class/term) wording. */
    public function isSchool(): bool
    {
        return in_array($this->type, ['secondary_school', 'primary_school'], true);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function lecturers(): HasMany
    {
        return $this->hasMany(Lecturer::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

   public function scopeActive($query)
{
    return $query->where('status', 'active');
}

    public function getTotalStudentsCount(): int
    {
        return $this->students()->whereHas('user', fn($q) => $q->active())->count();
    }

    public function getTotalLecturersCount(): int
    {
        return $this->lecturers()->whereHas('user', fn($q) => $q->active())->count();
    }

    public function getTotalDepartmentsCount(): int
    {
        return $this->departments()->where('is_active', true)->count();
    }

    public function getTotalCoursesCount(): int
    {
        return $this->courses()->where('status', 'active')->count();
    }

    public function getLogoUrl(): string
    {
        return $this->logo ? asset('storage/' . $this->logo) : asset('images/institution-default.svg');
    }

    public function getStatusColor(): string
    {
        return match($this->status) {
            'active' => 'success',
            'inactive' => 'secondary',
            'suspended' => 'danger',
            default => 'secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match($this->status) {
            'active' => 'Active',
            'inactive' => 'Inactive',
            'suspended' => 'Suspended',
            default => ucfirst($this->status),
        };
    }
}