<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Student extends Model
{
    use BelongsToInstitution, HasFactory;

    protected $table = 'students';

    protected $fillable = [
        'user_id',
        'university_id',
        'department_id',
        'programme_id',
        'student_id',
        'year',
        'semester',
        'enrollment_status',
        'enrollment_date',
        'cgpa',
        'total_credits',
        'academic_history',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'cgpa' => 'decimal:2',
        'academic_history' => 'json',
    ];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'enrollments');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(ParentModel::class, 'parent_child_links', 'student_id', 'parent_id')
            ->wherePivot('status', 'approved')
            ->wherePivotNotNull('verified_at')
            ->wherePivotNull('revoked_at')
            ->withPivot('status', 'relationship', 'requested_at', 'approved_at', 'verified_at')
            ->withTimestamps();
    }

    public function parentChildLinks(): HasMany { return $this->hasMany(ParentChildLink::class); }

    public function aiInsights(): HasMany
    {
        return $this->hasMany(AiInsight::class);
    }

    public function getAttendanceRate(): float
    {
        $total = $this->attendances()->count();
        if ($total === 0) return 0;
        $present = $this->attendances()->whereIn('status', ['present', 'excused'])->count();
        return round(($present / $total) * 100, 1);
    }

    public function getAttendanceStats(): array
    {
        $total = $this->attendances()->count();
        if ($total === 0) {
            return [
                'total' => 0,
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'excused' => 0,
                'rate' => 0,
            ];
        }

        return [
            'total' => $total,
            'present' => $this->attendances()->where('status', 'present')->count(),
            'absent' => $this->attendances()->where('status', 'absent')->count(),
            'late' => $this->attendances()->where('status', 'late')->count(),
            'excused' => $this->attendances()->where('status', 'excused')->count(),
            'rate' => $this->getAttendanceRate(),
        ];
    }

    public function getCurrentEnrollments()
    {
        return $this->enrollments()
            ->where('status', 'enrolled')
            ->where('semester', $this->semester)
            ->where('academic_year', now()->year . '-' . (now()->year + 1))
            ->whereHas('course', function ($query) {
                $academicYear = now()->year . '-' . (now()->year + 1);

                $query->where('university_id', $this->university_id)
                    ->where('department_id', $this->department_id)
                    ->where('year', $this->year)
                    ->where('semester', $this->semester)
                    ->where('status', 'active')
                    ->where(function ($sessionQuery) use ($academicYear) {
                        $sessionQuery->whereNull('academic_year')->orWhere('academic_year', $academicYear);
                    });
            })
            ->with('course')
            ->get();
    }

    public function getRecentResults(int $limit = 5)
    {
        return $this->results()
            ->where('status', 'published')
            ->with('course')
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function getPaymentSummary(): array
    {
        $totalDue = $this->payments()->sum('amount');
        $totalPaid = $this->payments()->sum('paid_amount');
        $totalBalance = max(0, $totalDue - $totalPaid);

        return [
            'total_due' => $totalDue,
            'total_paid' => $totalPaid,
            'balance' => $totalBalance,
            'overdue_count' => $this->payments()->where('status', 'overdue')->count(),
            'pending_count' => $this->payments()->where('status', 'pending')->count(),
        ];
    }

    public function getGradeDistribution(): array
    {
        return $this->results()
            ->where('status', 'published')
            ->selectRaw('grade, COUNT(*) as count')
            ->groupBy('grade')
            ->pluck('count', 'grade')
            ->toArray();
    }

    public function getPerformanceTrend(): array
    {
        return $this->results()
            ->where('status', 'published')
            ->selectRaw('semester, academic_year, AVG(total_score) as average_score')
            ->groupBy('semester', 'academic_year')
            ->orderBy('academic_year')
            ->orderBy('semester')
            ->get()
            ->toArray();
    }

    public function scopeActive($query)
    {
        return $query->where('enrollment_status', 'active');
    }

    public function scopeByDepartment($query, int $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByYear($query, string $year)
    {
        return $query->where('year', $year);
    }

    public function getCurrentGPA(): ?float
    {
        return app(\App\Services\AcademicPerformanceService::class)->analyze($this)['current_gpa'];
    }

    public function getAcademicStanding(): string
    {
        $gpa = $this->cgpa ?? 0;
        return match(true) {
            $gpa >= 3.5 => 'First Class',
            $gpa >= 3.0 => 'Second Class Upper',
            $gpa >= 2.5 => 'Second Class Lower',
            $gpa >= 2.0 => 'Third Class',
            $gpa >= 1.0 => 'Pass',
            default => 'Probation',
        };
    }
}
