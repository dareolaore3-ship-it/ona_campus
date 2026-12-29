<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Notification;
use App\Models\Result;
use App\Models\Student;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ResultsModuleTest extends TestCase
{
    use RefreshDatabase;

    private function setupResultData(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $lecturer = Lecturer::where('employee_id', 'EMP-001')->firstOrFail();
        $student = Student::where('department_id', $lecturer->department_id)->firstOrFail();
        $course = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $lecturer->id, 'code' => 'RES 401', 'name' => 'Results Audit',
            'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
            'academic_year' => now()->year . '-' . (now()->year + 1), 'type' => 'core',
            'hours_per_week' => 3, 'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturer->id,
            'semester' => $course->semester, 'academic_year' => $course->academic_year,
            'status' => 'enrolled', 'enrollment_date' => now(),
        ]);
        return [$lecturer, $student, $course];
    }

    private function payload(Student $student, Course $course, array $scores = []): array
    {
        return array_merge([
            'student_id' => $student->id, 'course_id' => $course->id, 'semester' => $course->semester,
            'academic_year' => $course->academic_year, 'assignment_score' => 80, 'midterm_score' => 70,
            'final_score' => 90, 'practical_score' => 60, 'credit_hours' => 3,
        ], $scores);
    }

    public function test_lecturer_can_create_edit_and_publish_result_without_duplicates(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->actingAs($lecturer->user)->get(route('lecturer.results', ['course' => $course->id]))->assertOk()->assertSee($student->student_id);
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course))->assertRedirect();
        $this->assertDatabaseHas('results', ['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'draft', 'total_score' => 75]);
        $result = Result::firstOrFail();
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course, ['assignment_score' => 95]))->assertRedirect();
        $this->assertSame(1, Result::where('student_id', $student->id)->where('course_id', $course->id)->count());
        $this->assertSame('78.75', (string) Result::first()->total_score);
        $this->actingAs($lecturer->user)->post(route('lecturer.results.publish'), ['result_ids' => [$result->id]])->assertRedirect();
        $this->assertDatabaseHas('results', ['id' => $result->id, 'status' => 'published']);
        $this->actingAs($student->user)->get(route('student.results'))->assertOk()->assertSee('Results Audit');
        $this->assertDatabaseHas('notifications', ['user_id' => $student->user_id, 'title' => 'Results Published']);
    }

    public function test_course_credit_hours_are_used_instead_of_client_input(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();

        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course, [
            'credit_hours' => 99,
        ]))->assertRedirect();

        $this->assertDatabaseHas('results', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'credit_hours' => $course->credits,
        ]);
    }

    public function test_zero_is_valid_and_invalid_scores_are_rejected(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course, [
            'assignment_score' => 0, 'midterm_score' => 0, 'final_score' => 0, 'practical_score' => 0,
        ]))->assertRedirect();
        $this->assertDatabaseHas('results', ['student_id' => $student->id, 'total_score' => 0, 'grade' => 'F']);
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course, ['final_score' => 101]))->assertSessionHasErrors('final_score');
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course, ['final_score' => -1]))->assertSessionHasErrors('final_score');
    }

    public function test_unpublished_results_are_hidden_and_wrong_course_or_enrollment_is_rejected(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course))->assertRedirect();
        $this->actingAs($student->user)->get(route('student.results'))->assertOk()->assertDontSee('Results Audit');
        Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->update(['academic_year' => '1900-1901']);
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), $this->payload($student, $course))->assertStatus(422);
    }
}
