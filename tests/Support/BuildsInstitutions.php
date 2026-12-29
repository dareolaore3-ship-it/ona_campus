<?php

namespace Tests\Support;

use App\Models\Course;
use App\Models\Department;
use App\Models\Lecturer;
use App\Models\ParentModel;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Support\Str;

/** Synthetic institutions for authorization and tenant-isolation tests. No real people. */
trait BuildsInstitutions
{
    protected function role(string $slug): Role
    {
        return Role::firstOrCreate(['slug' => $slug], ['name' => Str::headline($slug), 'is_active' => true]);
    }

    protected function makeUser(string $role, ?University $institution, array $attributes = []): User
    {
        return User::create(array_merge([
            'role_id' => $this->role($role)->id,
            'university_id' => $institution?->id,
            'name' => Str::headline($role) . ' ' . Str::random(5),
            'email' => Str::lower(Str::random(10)) . '@example.test',
            'password' => 'password',
            'is_active' => true,
        ], $attributes));
    }

    /** @return array{institution: University, admin: User, department: Department, lecturer: Lecturer, student: Student, course: Course, parent: ParentModel} */
    protected function makeInstitution(string $code, array $attributes = []): array
    {
        $institution = University::create(array_merge(['name' => "Institution {$code}", 'code' => $code, 'status' => 'active'], $attributes));
        $admin = $this->makeUser(Role::UNIVERSITY_ADMIN, $institution);
        $department = Department::create(['university_id' => $institution->id, 'name' => "Dept {$code}", 'code' => "D-{$code}", 'is_active' => true]);
        $lecturerUser = $this->makeUser(Role::LECTURER, $institution);
        $lecturer = Lecturer::create(['user_id' => $lecturerUser->id, 'university_id' => $institution->id, 'department_id' => $department->id, 'employee_id' => "EMP-{$code}"]);
        $studentUser = $this->makeUser(Role::STUDENT, $institution);
        $student = Student::create(['user_id' => $studentUser->id, 'university_id' => $institution->id, 'department_id' => $department->id, 'student_id' => "STU-{$code}-001", 'year' => '1', 'semester' => '1']);
        $course = Course::create(['university_id' => $institution->id, 'department_id' => $department->id, 'lecturer_id' => $lecturer->id, 'code' => "C-{$code}", 'name' => "Course {$code}", 'credits' => 3, 'year' => '1', 'semester' => '1', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        $parentUser = $this->makeUser(Role::PARENT, $institution);
        $parent = ParentModel::create(['user_id' => $parentUser->id, 'parent_id' => "PAR-{$code}-001", 'relationship' => 'guardian']);

        return compact('institution', 'admin', 'department', 'lecturer', 'student', 'course', 'parent');
    }
}
