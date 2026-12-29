<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use App\Models\Timetable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lecturer extends Model
{
    use BelongsToInstitution, HasFactory;

    protected $fillable = [
        'user_id',
        'university_id',
        'department_id',
        'employee_id',
        'qualification',
        'specialization',
        'employment_type',
        'status',
        'joining_date',
        'bio',
        'expertise_areas',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'expertise_areas' => 'json',
    ];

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

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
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

    public function getTotalStudents(): int
    {
        return Enrollment::whereIn('course_id', $this->courses()->pluck('id'))
            ->where('status', 'enrolled')
            ->distinct('student_id')
            ->count('student_id');
    }

    public function getTotalCourses(): int
    {
        return $this->courses()->where('status', 'active')->count();
    }

    public function getRecentAttendance(int $limit = 10)
    {
        return $this->attendances()
            ->with(['student.user', 'course'])
            ->latest('date')
            ->limit($limit)
            ->get();
    }

    public function getWeeklySchedule(): array
    {
        return Timetable::where('lecturer_id', $this->id)
            ->where('academic_year', app(\App\Services\Academic\AcademicCalendar::class)->currentAcademicYear($this->university_id))
            ->where('entry_type', '!=', 'exam')
            ->with('course')
            ->orderBy('start_time')
            ->get()
            ->sortBy(fn ($entry) => array_search($entry->day, \App\Services\Academic\PersonalTimetable::DAYS, true) . $entry->start_time)
            ->values()->map(fn ($entry) => [
                'course' => $entry->course->name, 'code' => $entry->course->code,
                'students' => $entry->course->enrollments()->where('status', 'enrolled')->where('semester', $entry->semester)->where('academic_year', $entry->academic_year)->count(),
                'time' => substr($entry->start_time, 0, 5) . ' - ' . substr($entry->end_time, 0, 5),
                'day' => $entry->day, 'venue' => $entry->venue, 'year' => $entry->year,
                'semester' => $entry->semester,
            ])->all();
    }

    public function getPerformanceMetrics(): array
    {
        $totalStudents = $this->getTotalStudents();
        $averagePassRate = $this->results()
            ->where('status', 'published')
            ->selectRaw('COUNT(CASE WHEN grade_points >= 2.0 THEN 1 END) * 100.0 / COUNT(*) as pass_rate')
            ->value('pass_rate') ?? 0;

        return [
            'total_students' => $totalStudents,
            'total_courses' => $this->getTotalCourses(),
            'average_pass_rate' => round($averagePassRate, 1),
            'total_results_published' => $this->results()->where('status', 'published')->count(),
        ];
    }
}
