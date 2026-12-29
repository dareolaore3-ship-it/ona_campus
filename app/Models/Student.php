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

    /** Archived rows of the old recorded-payments ledger (read-only; see invoices()). */
    public function legacyPayments(): HasMany
    {
        return $this->hasMany(LegacyPayment::class);
    }

    /** Every payment on this student's invoices (the single fee ledger). */
    public function feePayments(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(FeePayment::class, Invoice::class);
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

    /** Same formula as AttendanceService::tally(): excused excluded, late per institution rule. */
    public function getAttendanceRate(): float
    {
        return (float) ($this->getAttendanceStats()['rate']);
    }

    public function getAttendanceStats(): array
    {
        $counts = $this->attendances()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $tally = \App\Services\Academic\AttendanceService::tally($counts, (bool) ($this->university?->setting('late_counts_as_present') ?? true));

        return ['total' => $tally['total'], 'present' => $tally['present'], 'absent' => $tally['absent'], 'late' => $tally['late'], 'excused' => $tally['excused'], 'rate' => $tally['percentage'] ?? 0];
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
        return app(\App\Services\Finance\FeeLedger::class)->summarize(
            app(\App\Services\Finance\FeeLedger::class)->invoicesFor([$this->id])->withoutGlobalScope('institution')->get()
        );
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
