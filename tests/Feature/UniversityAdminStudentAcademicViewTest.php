<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UniversityAdminStudentAcademicViewTest extends TestCase
{
    use RefreshDatabase;

    private function setupData(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $student = Student::where('university_id', $admin->university_id)->firstOrFail();
        $course = Course::create([
            'university_id' => $admin->university_id,
            'department_id' => $student->department_id,
            'code' => 'ORG-101',
            'name' => 'Academic Organization',
            'credits' => 3,
            'year' => $student->year,
            'semester' => $student->semester,
            'academic_year' => now()->year . '-' . (now()->year + 1),
            'type' => 'core',
            'hours_per_week' => 3,
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'semester' => $student->semester,
            'academic_year' => $course->academic_year,
            'status' => 'enrolled',
            'enrollment_date' => now(),
        ]);

        return [$admin, $student, $course];
    }

    public function test_admin_sees_academic_information_and_current_course_filter_works(): void
    {
        [$admin, $student, $course] = $this->setupData();

        $this->actingAs($admin)->get(route('universityadmin.students'))
            ->assertOk()
            ->assertSee($student->student_id)
            ->assertSee($student->department->name)
            ->assertSee($course->code)
            ->assertSee($student->year . '00L');
        $this->actingAs($admin)->get(route('universityadmin.students', ['course' => $course->id]))
            ->assertOk()->assertSee($student->student_id)->assertSee($course->code);
    }

    public function test_department_level_and_combined_filters_are_server_side(): void
    {
        [$admin, $student, $course] = $this->setupData();
        $params = ['department' => $student->department_id, 'year' => $student->year, 'course' => $course->id];

        $this->actingAs($admin)->get(route('universityadmin.students', $params))
            ->assertOk()->assertSee($student->student_id)->assertSee($course->code);
        $this->actingAs($admin)->get(route('universityadmin.students', ['department' => $student->department_id]))
            ->assertOk()->assertSee($student->student_id);
        $this->actingAs($admin)->get(route('universityadmin.students', ['year' => $student->year]))
            ->assertOk()->assertSee($student->student_id);
    }

    public function test_foreign_students_departments_and_courses_cannot_be_exposed(): void
    {
        [$admin] = $this->setupData();
        $foreignUniversity = University::create(['name' => 'Foreign Academic University', 'code' => 'FOREIGN-ORG', 'status' => 'active']);
        $foreignDepartment = Department::create(['university_id' => $foreignUniversity->id, 'name' => 'Foreign Department', 'code' => 'F-ORG']);
        $foreignUser = User::create([
            'role_id' => Role::where('slug', Role::STUDENT)->value('id'),
            'university_id' => $foreignUniversity->id,
            'department_id' => $foreignDepartment->id,
            'name' => 'Foreign Academic Student',
            'email' => 'foreign-academic@example.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $foreignStudent = Student::create([
            'user_id' => $foreignUser->id,
            'university_id' => $foreignUniversity->id,
            'department_id' => $foreignDepartment->id,
            'student_id' => 'STU-FOREIGN-ORG',
            'year' => '1',
            'semester' => '1',
        ]);
        $foreignCourse = Course::create([
            'university_id' => $foreignUniversity->id,
            'department_id' => $foreignDepartment->id,
            'code' => 'FOREIGN-101',
            'name' => 'Foreign Course',
            'credits' => 3,
            'year' => '1',
            'semester' => '1',
            'academic_year' => now()->year . '-' . (now()->year + 1),
            'type' => 'core',
            'hours_per_week' => 3,
            'status' => 'active',
        ]);
        Enrollment::create(['student_id' => $foreignStudent->id, 'course_id' => $foreignCourse->id, 'semester' => '1', 'academic_year' => $foreignCourse->academic_year, 'status' => 'enrolled']);

        $this->actingAs($admin)->get(route('universityadmin.students'))->assertOk()->assertDontSee('STU-FOREIGN-ORG')->assertDontSee('Foreign Academic Student');
        $this->actingAs($admin)->get(route('universityadmin.students', ['department' => $foreignDepartment->id]))->assertOk()->assertDontSee('STU-FOREIGN-ORG');
        $this->actingAs($admin)->get(route('universityadmin.students', ['course' => $foreignCourse->id]))->assertOk()->assertDontSee('STU-FOREIGN-ORG');
    }

    public function test_old_or_inactive_enrollments_are_not_current_courses(): void
    {
        [$admin, $student, $course] = $this->setupData();
        $oldCourse = Course::create([
            'university_id' => $admin->university_id, 'department_id' => $student->department_id,
            'code' => 'OLD-ORG', 'name' => 'Old Academic Course', 'credits' => 3,
            'year' => $student->year, 'semester' => $student->semester,
            'academic_year' => '1900-1901', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $oldCourse->id, 'semester' => $student->semester, 'academic_year' => '1900-1901', 'status' => 'enrolled']);
        $inactiveCourse = Course::create([
            'university_id' => $admin->university_id, 'department_id' => $student->department_id,
            'code' => 'INACTIVE-ORG', 'name' => 'Inactive Academic Course', 'credits' => 3,
            'year' => $student->year, 'semester' => $student->semester,
            'academic_year' => $course->academic_year, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $inactiveCourse->id, 'semester' => $student->semester, 'academic_year' => $course->academic_year, 'status' => 'completed']);

        $response = $this->actingAs($admin)->get(route('universityadmin.students'))->assertOk()->assertSee('ORG-101');
        $table = explode('</tbody>', explode('<tbody>', $response->getContent(), 2)[1], 2)[0];
        $this->assertStringNotContainsString('OLD-ORG', $table);
        $this->assertStringNotContainsString('INACTIVE-ORG', $table);
    }
}
