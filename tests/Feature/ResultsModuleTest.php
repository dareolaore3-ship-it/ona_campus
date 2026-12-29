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
        \App\Models\GradingScale::createFromPreset($student->university_id, 'school_percentage'); // CA 40 + exam 60
        return [$lecturer, $student, $course];
    }

    private function save(Lecturer $lecturer, Course $course, Student $student, $ca, $exam)
    {
        return $this->actingAs($lecturer->user)->post(route('lecturer.gradebook.save', [$course, 'academic_year' => $course->academic_year, 'semester' => $course->semester]), ['scores' => [$student->id => ['ca' => $ca, 'exam' => $exam]]]);
    }

    public function test_lecturer_can_create_edit_and_publish_result_without_duplicates(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->actingAs($lecturer->user)->get(route('lecturer.gradebook', $course))->assertOk()->assertSee($student->student_id);
        $this->save($lecturer, $course, $student, 30, 45)->assertSessionHas('success');
        $this->assertDatabaseHas('results', ['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'draft', 'total_score' => 75]);
        $result = Result::firstOrFail();
        $this->save($lecturer, $course, $student, 34, 45)->assertSessionHas('success');
        $this->assertSame(1, Result::where('student_id', $student->id)->where('course_id', $course->id)->count());
        $this->assertSame('79.00', (string) Result::first()->total_score);
        // Without an approval workflow, submitting from the gradebook goes to review; the institution publishes.
        $this->actingAs($lecturer->user)->post(route('lecturer.gradebook.submit', [$course, 'academic_year' => $course->academic_year, 'semester' => $course->semester]))->assertSessionHas('success');
        $admin = \App\Models\User::where('email', 'university@edusync.com')->firstOrFail();
        $this->actingAs($admin)->post(route('universityadmin.results.decide', [$course, 'academic_year' => $course->academic_year, 'semester' => $course->semester]), ['action' => 'approve'])->assertSessionHas('success');
        $this->post(route('universityadmin.results.decide', [$course, 'academic_year' => $course->academic_year, 'semester' => $course->semester]), ['action' => 'publish'])->assertSessionHas('success');
        $this->assertDatabaseHas('results', ['id' => $result->id, 'status' => 'published']);
        $this->actingAs($student->user)->get(route('student.results'))->assertOk()->assertSee('Results Audit');
        $this->assertDatabaseHas('notifications', ['user_id' => $student->user_id, 'category' => 'results']);
    }

    public function test_course_credit_hours_are_used_instead_of_client_input(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->actingAs($lecturer->user)->post(route('lecturer.gradebook.save', [$course, 'academic_year' => $course->academic_year, 'semester' => $course->semester]), ['scores' => [$student->id => ['ca' => 20, 'exam' => 40]], 'credit_hours' => 99])->assertSessionHas('success');
        $this->assertDatabaseHas('results', ['student_id' => $student->id, 'course_id' => $course->id, 'credit_hours' => $course->credits]);
    }

    public function test_zero_is_valid_and_invalid_scores_are_rejected(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->save($lecturer, $course, $student, 0, 0)->assertSessionHas('success');
        $this->assertDatabaseHas('results', ['student_id' => $student->id, 'total_score' => 0, 'grade' => 'F']);
        $this->save($lecturer, $course, $student, 0, 101)->assertSessionHasErrors();
        $this->save($lecturer, $course, $student, -1, 0)->assertSessionHasErrors();
    }

    public function test_unpublished_results_are_hidden_and_wrong_course_or_enrollment_is_rejected(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->save($lecturer, $course, $student, 25, 50)->assertSessionHas('success');
        $this->actingAs($student->user)->get(route('student.results'))->assertOk()->assertDontSee('Results Audit');
        Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->update(['academic_year' => '1900-1901']);
        $this->save($lecturer, $course, $student, 25, 50)->assertSessionHasErrors('scores');
    }

    public function test_retired_quick_entry_endpoint_writes_nothing(): void
    {
        [$lecturer, $student, $course] = $this->setupResultData();
        $this->actingAs($lecturer->user)->post(route('lecturer.results.store'), [
            'student_id' => $student->id, 'course_id' => $course->id, 'semester' => $course->semester, 'academic_year' => $course->academic_year,
            'assignment_score' => 80, 'midterm_score' => 70, 'final_score' => 90, 'practical_score' => 60,
        ])->assertStatus(410);
        $this->assertSame(0, Result::count());
    }
}
