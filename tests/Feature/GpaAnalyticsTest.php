<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Result;
use App\Models\Student;
use App\Models\User;
use App\Services\AcademicPerformanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GpaAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function setupStudents(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $students = Student::orderBy('id')->take(3)->get();
        $students[0]->update(['semester' => '1']);
        $students[1]->update(['semester' => '1']);
        $students[2]->update(['semester' => '2']);

        return $students->all();
    }

    private function addResult(Student $student, string $code, string $semester, string $academicYear, float $score, int $credits, string $status = 'published'): Result
    {
        $course = Course::create([
            'university_id' => $student->university_id,
            'department_id' => $student->department_id,
            'code' => $code,
            'name' => $code . ' Performance Course',
            'credits' => $credits,
            'year' => $student->year,
            'semester' => $semester,
            'academic_year' => $academicYear,
            'type' => 'core',
            'hours_per_week' => 3,
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'semester' => $semester,
            'academic_year' => $academicYear,
            'status' => 'enrolled',
            'enrollment_date' => now(),
        ]);
        $result = Result::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'semester' => $semester,
            'academic_year' => $academicYear,
            'assignment_score' => $score,
            'midterm_score' => $score,
            'final_score' => $score,
            'practical_score' => $score,
            'credit_hours' => $credits,
            'status' => $status,
        ]);
        $result->calculateTotal();
        $result->save();

        return $result;
    }

    public function test_strong_student_has_weighted_gpa_and_cgpa(): void
    {
        [$student] = $this->setupStudents();
        $academicYear = now()->year . '-' . (now()->year + 1);
        $this->addResult($student, 'EXCELLENT-A', '1', $academicYear, 80, 3);
        $this->addResult($student, 'EXCELLENT-B', '1', $academicYear, 65, 2);
        $analytics = app(AcademicPerformanceService::class)->analyze($student->fresh());

        $this->assertSame(3.6, $analytics['current_gpa']);
        $this->assertSame(3.6, $analytics['cgpa']);
        $this->assertSame(5, $analytics['total_credits_attempted']);
        $this->assertSame(5, $analytics['total_credits_earned']);
        $this->assertSame(2, $analytics['passed_courses']);
        $this->assertSame('Excellent', $analytics['academic_status']);
    }

    public function test_at_risk_student_includes_failed_course_and_zero_score(): void
    {
        [, $student] = $this->setupStudents();
        $academicYear = now()->year . '-' . (now()->year + 1);
        $this->addResult($student, 'MIXED-A', '1', $academicYear, 80, 3);
        $zero = $this->addResult($student, 'MIXED-F', '1', $academicYear, 0, 3);
        $analytics = app(AcademicPerformanceService::class)->analyze($student->fresh());

        $this->assertSame('F', $zero->grade);
        $this->assertSame(2.0, $analytics['current_gpa']);
        $this->assertSame(1, $analytics['failed_courses']);
        $this->assertSame(1, $analytics['passed_courses']);
        $this->assertSame('At Risk', $analytics['academic_status']);
    }

    public function test_improving_student_reports_previous_and_current_semester_gpa(): void
    {
        [, , $student] = $this->setupStudents();
        $previousYear = (now()->year - 1) . '-' . now()->year;
        $currentYear = now()->year . '-' . (now()->year + 1);
        $this->addResult($student, 'IMPROVE-OLD', '1', $previousYear, 50, 3);
        $this->addResult($student, 'IMPROVE-NOW', '2', $currentYear, 80, 3);
        $analytics = app(AcademicPerformanceService::class)->analyze($student->fresh());

        $this->assertSame(2.0, $analytics['previous_gpa']);
        $this->assertSame(4.0, $analytics['current_gpa']);
        $this->assertSame(3.0, $analytics['cgpa']);
        $this->assertCount(2, $analytics['semester_gpa']);
    }

    public function test_unpublished_results_are_excluded_and_student_privacy_is_preserved(): void
    {
        [$studentA, $studentB] = $this->setupStudents();
        $academicYear = now()->year . '-' . (now()->year + 1);
        $this->addResult($studentA, 'PRIVATE-A', '1', $academicYear, 80, 3);
        $this->addResult($studentA, 'PRIVATE-DRAFT', '1', $academicYear, 0, 3, 'draft');
        $this->addResult($studentB, 'PRIVATE-B', '1', $academicYear, 50, 3);

        $this->actingAs($studentA->user)->get(route('student.gpa-analytics'))
            ->assertOk()->assertSee('PRIVATE-A Performance Course')->assertDontSee('PRIVATE-B Performance Course')->assertDontSee('PRIVATE-DRAFT Performance Course');
        $this->assertSame(4.0, app(AcademicPerformanceService::class)->analyze($studentA->fresh())['cgpa']);
    }

    public function test_university_admin_cannot_view_another_student_through_student_dashboard(): void
    {
        [$studentA, $studentB] = $this->setupStudents();
        $this->actingAs(User::where('email', 'university@edusync.com')->firstOrFail())
            ->get(route('student.gpa-analytics'))->assertForbidden();
        $this->assertNotSame($studentA->id, $studentB->id);
    }
}
