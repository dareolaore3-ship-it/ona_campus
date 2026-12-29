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
        'settings',
    ];

    public const TYPES = [
        'university' => 'University',
        'polytechnic' => 'Polytechnic',
        'college_of_education' => 'College of Education',
        'secondary_school' => 'Secondary School',
        'primary_school' => 'Primary School',
    ];

    public const PARENT_ACCESS_POLICIES = [
        'student_consent' => 'The student approves the request, then an administrator verifies the relationship (recommended for adult learners)',
        'admin_verification' => 'An administrator verifies the relationship; no student approval step (suited to schools with younger learners)',
        'disabled' => 'Parent access is switched off for this institution',
    ];

    protected $casts = [
        'status' => 'string',
        'public_profile_enabled' => 'boolean',
        'settings' => 'array',
    ];

    /**
     * Institution-level settings and their defaults. Defaults keep the behaviour
     * institutions had before these settings existed.
     */
    public const SETTING_DEFAULTS = [
        'results_require_approval' => false,
        'registration_requires_approval' => false,
        'registration_requires_hod_approval' => false,
        'results_require_hod_review' => false,
        'results_require_faculty_review' => false,
        'min_credits_per_term' => 0,
        'max_credits_per_term' => 30,
        'attendance_threshold' => 75,
        'late_counts_as_present' => true,
        'admissions_open' => false,
        'student_id_prefix' => null,
        'currency' => 'NGN',
        'bank_payment_instructions' => null,
        'notify_parents_attendance' => true,
        'library_loan_days' => 14,
        'library_fine_per_day' => 50,
        'library_max_loans' => 4,
    ];

    public function setting(string $key, mixed $default = null): mixed
    {
        $settings = $this->settings ?? [];

        return array_key_exists($key, $settings) ? $settings[$key] : ($default ?? (self::SETTING_DEFAULTS[$key] ?? null));
    }

    public function putSettings(array $values): void
    {
        $this->settings = array_merge($this->settings ?? [], array_intersect_key($values, self::SETTING_DEFAULTS));
        $this->save();
    }

    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class);
    }

    public function academicSessions(): HasMany
    {
        return $this->hasMany(AcademicSession::class);
    }

    public function gradingScales(): HasMany
    {
        return $this->hasMany(GradingScale::class);
    }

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