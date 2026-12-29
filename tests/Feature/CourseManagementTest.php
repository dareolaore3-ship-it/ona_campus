<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_assigns_edits_and_unassigns_a_course(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $lecturer = Lecturer::where('employee_id', 'EMP-001')->firstOrFail();
        $department = Department::whereKey($lecturer->department_id)->firstOrFail();

        $this->actingAs($admin)->post(route('universityadmin.courses.store'), [
            'name' => 'Advanced Database Systems', 'code' => 'CSC 401', 'department_id' => $department->id,
            'lecturer_id' => $lecturer->id, 'credits' => 3, 'year' => '2', 'semester' => '1',
            'academic_year' => '2026-2027', 'type' => 'core', 'hours_per_week' => 3,
        ])->assertRedirect();

        $course = Course::where('code', 'CSC 401')->firstOrFail();
        $this->assertSame($lecturer->id, $course->lecturer_id);
        $this->assertSame('2026-2027', $course->academic_year);

        $this->actingAs($admin)->put(route('universityadmin.courses.update', $course), [
            'name' => 'Advanced Database Systems II', 'code' => 'CSC 401', 'department_id' => $department->id,
            'lecturer_id' => $lecturer->id, 'credits' => 3, 'year' => '2', 'semester' => '1',
            'academic_year' => '2026-2027', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ])->assertRedirect();
        $this->assertSame('Advanced Database Systems II', $course->fresh()->name);

        $this->actingAs($admin)->post(route('universityadmin.courses.assign-lecturer', $course), ['lecturer_id' => ''])
            ->assertRedirect();
        $this->assertNull($course->fresh()->lecturer_id);
    }

    public function test_lecturer_only_sees_assigned_course_and_student_can_enroll_in_it(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $lecturer = Lecturer::where('employee_id', 'EMP-001')->firstOrFail();
        $student = Student::where('department_id', $lecturer->department_id)->firstOrFail();
        $course = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $lecturer->id, 'code' => 'CSC 499', 'name' => 'Defense Project',
            'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
            'academic_year' => now()->year . '-' . (now()->year + 1), 'type' => 'core', 'hours_per_week' => 3,
            'status' => 'active',
        ]);

        $this->actingAs($lecturer->user)->get(route('lecturer.courses'))->assertOk()->assertSee('CSC 499');
        $this->actingAs($student->user)->get(route('student.courses'))->assertOk()->assertSee('CSC 499');
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $course->id])->assertRedirect();
        $this->assertDatabaseHas('enrollments', ['course_id' => $course->id, 'student_id' => $student->id, 'status' => 'enrolled']);
        $this->actingAs($lecturer->user)->get(route('lecturer.courses.students', $course))->assertOk()->assertSee($student->student_id);
    }

    public function test_student_cannot_enroll_in_a_course_from_another_academic_session(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::firstOrFail();
        $course = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'code' => 'OLD 401', 'name' => 'Old Session Course', 'credits' => 3,
            'year' => $student->year, 'semester' => $student->semester, 'academic_year' => '1900-1901',
            'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);

        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $course->id])
            ->assertForbidden();
        $this->assertDatabaseMissing('enrollments', ['course_id' => $course->id, 'student_id' => $student->id]);
    }

    public function test_admin_rejects_invalid_academic_session_format(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $department = Department::where('university_id', $admin->university_id)->firstOrFail();

        $this->actingAs($admin)->from(route('universityadmin.courses'))
            ->post(route('universityadmin.courses.store'), [
                'name' => 'Invalid Session Course', 'code' => 'CSC 498', 'department_id' => $department->id,
                'credits' => 3, 'year' => '2', 'semester' => '1', 'academic_year' => '2026/2027',
                'type' => 'core', 'hours_per_week' => 3,
            ])->assertRedirect(route('universityadmin.courses'))
            ->assertSessionHasErrors('academic_year');

        $this->assertDatabaseMissing('courses', ['code' => 'CSC 498']);
    }

    public function test_admin_cannot_create_duplicate_course_code_in_same_university(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $department = Department::where('university_id', $admin->university_id)->firstOrFail();
        $payload = [
            'name' => 'First Course', 'code' => 'CSC 497', 'department_id' => $department->id,
            'credits' => 3, 'year' => '2', 'semester' => '1', 'academic_year' => '2026-2027',
            'type' => 'core', 'hours_per_week' => 3,
        ];

        $this->actingAs($admin)->post(route('universityadmin.courses.store'), $payload)->assertRedirect();
        $this->actingAs($admin)->post(route('universityadmin.courses.store'), $payload)
            ->assertSessionHasErrors('code');
    }
}
