<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UniversityAdminStudentCreationTest extends TestCase
{
    use RefreshDatabase;

    private function setupData(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $department = Department::where('university_id', $admin->university_id)->firstOrFail();

        return [$admin, $department];
    }

    private function payload(Department $department, string $suffix): array
    {
        return [
            'name' => "Created Student {$suffix}",
            'email' => "created-{$suffix}@example.test",
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'department_id' => $department->id,
            'year' => '1',
            'semester' => '1',
        ];
    }

    public function test_university_admin_creates_and_sees_student_in_its_portal(): void
    {
        [$admin, $department] = $this->setupData();
        $this->actingAs($admin)->post(route('universityadmin.students.store'), $this->payload($department, 'one'))->assertRedirect();
        $student = Student::whereHas('user', fn ($query) => $query->where('email', 'created-one@example.test'))->firstOrFail();

        $this->assertSame($admin->university_id, $student->university_id);
        $this->assertSame($admin->university_id, $student->user->university_id);
        $this->assertSame($department->id, $student->department_id);
        $this->actingAs($admin)->get(route('universityadmin.students'))->assertOk()->assertSee($student->student_id);
        $this->assertMatchesRegularExpression('/^STU-' . now()->year . '-\d{6}$/', $student->student_id);
    }

    public function test_two_students_receive_unique_ids_and_student_id_login_works(): void
    {
        [$admin, $department] = $this->setupData();
        foreach (['two', 'three'] as $suffix) {
            $this->actingAs($admin)->post(route('universityadmin.students.store'), $this->payload($department, $suffix))->assertRedirect();
        }
        $students = Student::whereHas('user', fn ($query) => $query->whereIn('email', ['created-two@example.test', 'created-three@example.test']))->get();
        $this->assertCount(2, $students->pluck('student_id')->unique());
        $student = $students->first();
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login'), ['identifier' => $student->student_id, 'password' => 'password123'])->assertRedirect(route('student.dashboard'));
    }

    public function test_foreign_department_and_client_university_are_rejected(): void
    {
        [$admin, $department] = $this->setupData();
        $foreignUniversity = University::create(['name' => 'Foreign University', 'code' => 'FOREIGN', 'status' => 'active']);
        $foreignDepartment = Department::create(['university_id' => $foreignUniversity->id, 'name' => 'Foreign Department', 'code' => 'FD']);
        $this->actingAs($admin)->post(route('universityadmin.students.store'), $this->payload($foreignDepartment, 'foreign'))->assertSessionHasErrors('department_id');
        $payload = $this->payload($department, 'tampered') + ['university_id' => $foreignUniversity->id];
        $this->actingAs($admin)->post(route('universityadmin.students.store'), $payload)->assertRedirect();
        $this->assertSame($admin->university_id, Student::whereHas('user', fn ($query) => $query->where('email', 'created-tampered@example.test'))->firstOrFail()->university_id);
    }

    public function test_unauthorized_roles_and_missing_fields_are_rejected(): void
    {
        [$admin, $department] = $this->setupData();
        $student = User::whereHas('student')->firstOrFail();
        $this->actingAs($student)->post(route('universityadmin.students.store'), $this->payload($department, 'blocked'))->assertForbidden();
        $this->actingAs($admin)->post(route('universityadmin.students.store'), [])->assertSessionHasErrors(['name', 'email', 'password', 'department_id', 'year', 'semester']);
        $this->assertGreaterThan(0, Student::where('university_id', $admin->university_id)->count());
    }
}
