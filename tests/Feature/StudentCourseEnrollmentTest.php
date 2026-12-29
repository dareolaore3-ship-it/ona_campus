<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentCourseEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function setupCourse(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $lecturer = Lecturer::where('employee_id', 'EMP-001')->firstOrFail();
        $course = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $lecturer->id, 'code' => 'ENR-101', 'name' => 'Enrollment Foundations',
            'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
            'academic_year' => now()->year . '-' . (now()->year + 1), 'type' => 'core',
            'hours_per_week' => 3, 'status' => 'active',
        ]);

        return [$student, $lecturer, $course];
    }

    public function test_student_can_view_and_enroll_in_a_valid_current_course(): void
    {
        [$student, $lecturer, $course] = $this->setupCourse();
        $this->actingAs($student->user)->get(route('student.courses'))->assertOk()->assertSee('ENR-101');
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $course->id])->assertRedirect();
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'enrolled']);
        $this->actingAs($lecturer->user)->get(route('lecturer.courses.students', $course))->assertOk()->assertSee($student->student_id);
    }

    public function test_demonstration_available_course_renders_form_and_moves_to_enrolled_courses(): void
    {
        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationEnrollmentSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $course = Course::where('code', 'DEMO-REG-104')->firstOrFail();

        $this->actingAs($student->user)->get(route('student.courses'))
            ->assertOk()->assertSee('Course Registration Demonstration')->assertSee(route('student.courses.enroll'), false);
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $course->id])->assertRedirect();
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'enrolled']);
        $this->actingAs($student->user)->get(route('student.courses'))
            ->assertOk()->assertSee('Course Registration Demonstration')
            ->assertSee(route('student.enrollments.drop', \App\Models\Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->firstOrFail()), false);
    }

    public function test_student_courses_page_displays_all_valid_current_enrollments_and_excludes_invalid_ones(): void
    {
        [$student, , $course] = $this->setupCourse();
        $session = now()->year . '-' . (now()->year + 1);
        $second = $course->replicate();
        $second->code = 'ENR-102';
        $second->name = 'Second Enrolled Course';
        $second->save();

        foreach ([$course, $second] as $enrolledCourse) {
            Enrollment::create([
                'student_id' => $student->id,
                'course_id' => $enrolledCourse->id,
                'semester' => $student->semester,
                'academic_year' => $session,
                'status' => 'enrolled',
            ]);
        }

        $dropped = $course->replicate();
        $dropped->code = 'ENR-DROPPED';
        $dropped->name = 'Dropped Course';
        $dropped->save();
        Enrollment::create(['student_id' => $student->id, 'course_id' => $dropped->id, 'semester' => $student->semester, 'academic_year' => $session, 'status' => 'dropped']);

        $old = $course->replicate();
        $old->code = 'ENR-OLD';
        $old->name = 'Old Session Course';
        $old->academic_year = '1900-1901';
        $old->save();
        Enrollment::create(['student_id' => $student->id, 'course_id' => $old->id, 'semester' => $student->semester, 'academic_year' => '1900-1901', 'status' => 'enrolled']);

        $this->actingAs($student->user)->get(route('student.courses'))
            ->assertOk()
            ->assertSee('ENR-101')
            ->assertSee('ENR-102')
            ->assertSee('Enrollment Foundations')
            ->assertSee('Second Enrolled Course')
            ->assertDontSee('Old Session Course');
    }

    public function test_student_enrollment_rejects_foreign_department_university_and_tampered_student_values(): void
    {
        [$student, , $course] = $this->setupCourse();
        $otherUniversity = University::create(['name' => 'Other Enrollment University', 'code' => 'ENR-OTHER', 'status' => 'active']);
        $otherDepartment = Department::create(['university_id' => $otherUniversity->id, 'name' => 'Other Department', 'code' => 'ENR-OD']);
        $foreignCourse = Course::create(['university_id' => $otherUniversity->id, 'department_id' => $otherDepartment->id, 'code' => 'FOREIGN-ENR', 'name' => 'Foreign Enrollment', 'credits' => 3, 'year' => $student->year, 'semester' => $student->semester, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $foreignCourse->id, 'student_id' => Student::whereKeyNot($student->id)->value('id'), 'university_id' => $otherUniversity->id])
            // Tenant isolation: another institution's course is invisible (404), not merely forbidden.
            ->assertNotFound();
        $this->assertDatabaseMissing('enrollments', ['student_id' => $student->id, 'course_id' => $foreignCourse->id]);
        $wrongDepartment = Course::create(['university_id' => $student->university_id, 'department_id' => Department::where('university_id', $student->university_id)->whereKeyNot($student->department_id)->value('id'), 'code' => 'WRONG-DEPT', 'name' => 'Wrong Department', 'credits' => 3, 'year' => $student->year, 'semester' => $student->semester, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $wrongDepartment->id])->assertForbidden();
    }

    public function test_different_students_receive_courses_for_their_own_profiles(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $students = Student::where('university_id', University::where('code', 'DEMO-UNI')->value('id'))->take(2)->get();
        $lecturer = Lecturer::where('employee_id', 'EMP-001')->firstOrFail();
        $session = now()->year . '-' . (now()->year + 1);
        $students[1]->update(['year' => $students[0]->year === '1' ? '2' : '1', 'semester' => $students[0]->semester]);
        $students[1]->refresh();

        foreach ($students as $index => $student) {
            Course::create([
                'university_id' => $student->university_id, 'department_id' => $student->department_id,
                'lecturer_id' => $lecturer->id, 'code' => 'PROFILE-' . $index, 'name' => 'Profile Course ' . $index,
                'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
                'academic_year' => $session, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
            ]);
        }

        foreach ($students as $index => $student) {
            $response = $this->actingAs($student->user)->get(route('student.courses'));
            $response->assertOk()->assertSee('Profile Course ' . $index);
            $response->assertDontSee('Profile Course ' . (1 - $index));
        }
    }

    public function test_duplicate_dropped_and_old_session_enrollments_are_handled(): void
    {
        [$student, , $course] = $this->setupCourse();
        $oldCourse = $course->replicate();
        $oldCourse->code = 'ENR-OLD';
        $oldCourse->name = 'Old Enrollment Session';
        $oldCourse->academic_year = '1900-1901';
        $oldCourse->save();
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $oldCourse->id])->assertForbidden();
        $this->assertDatabaseMissing('enrollments', ['student_id' => $student->id, 'course_id' => $oldCourse->id]);
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $course->id])->assertRedirect();
        $this->actingAs($student->user)->post(route('student.courses.enroll'), ['course_id' => $course->id])->assertRedirect();
        $this->assertSame(1, Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->where('status', 'enrolled')->count());
        $enrollment = Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->firstOrFail();
        $this->actingAs($student->user)->post(route('student.enrollments.drop', $enrollment))->assertRedirect();
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'dropped']);
        $this->assertSame(0, Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->where('status', 'enrolled')->count());
    }

    public function test_lecturer_and_admin_are_scoped_to_valid_enrollments_and_assignments(): void
    {
        [$student, $lecturer, $course] = $this->setupCourse();
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturer->id, 'semester' => $course->semester, 'academic_year' => $course->academic_year, 'status' => 'enrolled']);
        $otherLecturer = Lecturer::whereKeyNot($lecturer->id)->firstOrFail();
        $this->actingAs($otherLecturer->user)->get(route('lecturer.courses.students', $course))->assertForbidden();
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $this->actingAs($admin)->get(route('universityadmin.students', ['course' => $course->id]))->assertOk()->assertSee($student->student_id);
    }

    public function test_demonstration_enrollment_seeder_is_idempotent(): void
    {
        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $initialEnrollmentCount = Enrollment::where('student_id', $student->id)
            ->where('academic_year', now()->year . '-' . (now()->year + 1))
            ->where('status', 'enrolled')
            ->count();
        $this->seed(\Database\Seeders\DemonstrationEnrollmentSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationEnrollmentSeeder::class);
        $enrollments = Enrollment::where('student_id', $student->id)->where('academic_year', now()->year . '-' . (now()->year + 1))->where('status', 'enrolled')->get();
        $this->assertSame($initialEnrollmentCount, $enrollments->count());
        $this->assertSame($initialEnrollmentCount, $enrollments->unique(fn ($enrollment) => $enrollment->course_id . '|' . $enrollment->semester . '|' . $enrollment->academic_year)->count());
    }
}
