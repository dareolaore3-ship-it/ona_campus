<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    use BelongsToInstitution, HasFactory;

    protected $fillable = [
        'university_id',
        'department_id',
        'lecturer_id',
        'academic_year',
        'code',
        'name',
        'description',
        'credits',
        'year',
        'semester',
        'type',
        'hours_per_week',
        'max_students',
        'status',
        'prerequisites',
    ];

    protected $casts = [
        'prerequisites' => 'json',
    ];

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'enrollments');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByDepartment($query, int $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function getEnrolledStudentsCount(): int
    {
        return $this->enrollments()->where('status', 'enrolled')->count();
    }

    public function getAttendanceRate(): float
    {
        $total = $this->attendances()->count();
        if ($total === 0) return 0;
        $present = $this->attendances()->whereIn('status', ['present', 'excused'])->count();
        return round(($present / $total) * 100, 1);
    }

    public function getAverageScore(): ?float
    {
        return $this->results()
            ->where('status', 'published')
            ->avg('total_score');
    }

    public function getPassRate(): float
    {
        $total = $this->results()->where('status', 'published')->count();
        if ($total === 0) return 0;
        $passed = $this->results()
            ->where('status', 'published')
            ->where('grade_points', '>=', 2.0)
            ->count();
        return round(($passed / $total) * 100, 1);
    }

    public function getStatusColor(): string
    {
        return match($this->status) {
            'active' => 'success',
            'upcoming' => 'info',
            'completed' => 'secondary',
            'inactive' => 'danger',
            default => 'secondary',
        };
    }
}
