<?php

namespace Tests\Support;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\GradingScale;
use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\Result;
use App\Models\Student;
use App\Models\University;
use App\Services\Academic\AcademicCalendar;

/** Synthetic academic data for the platform tests. No real people. */
trait BuildsAcademicRecords
{
    protected function year(): string
    {
        return AcademicCalendar::legacyAcademicYear();
    }

    protected function enrol(Student $student, Course $course, string $status = 'enrolled', ?string $year = null): Enrollment
    {
        return Enrollment::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id,
            'semester' => (string) $course->semester, 'academic_year' => $year ?? $this->year(), 'status' => $status, 'enrollment_date' => now(),
        ]);
    }

    protected function fivePointScale(University $institution): GradingScale
    {
        return GradingScale::createFromPreset($institution->id, 'five_point');
    }

    protected function publishedResult(Student $student, Course $course, float $points, string $grade = 'A', ?string $year = null, string $semester = '1', ?int $units = null): Result
    {
        return Result::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'semester' => $semester, 'academic_year' => $year ?? $this->year(),
            'total_score' => 70, 'grade' => $grade, 'grade_points' => $points, 'credit_hours' => $units ?? $course->credits,
            'status' => 'published', 'approval_stage' => 'published', 'published_at' => now(),
        ]);
    }

    protected function linkParent(ParentModel $parent, Student $student): ParentChildLink
    {
        return ParentChildLink::create(['parent_id' => $parent->id, 'student_id' => $student->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);
    }

    protected function extraCourse(array $base, string $code, array $attributes = []): Course
    {
        return Course::create(array_merge([
            'university_id' => $base['institution']->id, 'department_id' => $base['department']->id, 'lecturer_id' => $base['lecturer']->id,
            'code' => $code, 'name' => "Course {$code}", 'credits' => 3, 'year' => '1', 'semester' => '1', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ], $attributes));
    }
}
