<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Lecturer;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UniversityAdminLecturerCreationTest extends TestCase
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
            'name' => "Created Lecturer {$suffix}",
            'email' => "created-lecturer-{$suffix}@example.test",
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'department_id' => $department->id,
            'employment_type' => 'full_time',
        ];
    }

    public function test_university_admin_creates_and_sees_lecturer_in_its_portal(): void
    {
        [$admin, $department] = $this->setupData();
        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), $this->payload($department, 'one'))->assertRedirect();
        $lecturer = Lecturer::whereHas('user', fn ($query) => $query->where('email', 'created-lecturer-one@example.test'))->firstOrFail();

        $this->assertSame($admin->university_id, $lecturer->university_id);
        $this->assertSame($admin->university_id, $lecturer->user->university_id);
        $this->assertSame($department->id, $lecturer->department_id);
        $this->assertMatchesRegularExpression('/^STAFF-' . now()->year . '-\d{6}$/', $lecturer->employee_id);
        $this->actingAs($admin)->get(route('universityadmin.lecturers'))->assertOk()->assertSee($lecturer->employee_id)->assertSee('EMP-001');
    }

    public function test_employee_id_is_server_generated_and_unique(): void
    {
        [$admin, $department] = $this->setupData();
        $first = $this->payload($department, 'two') + ['employee_id' => 'STAFF-9999-999999'];
        $second = $this->payload($department, 'three') + ['employee_id' => 'EMP-001'];
        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), $first)->assertRedirect();
        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), $second)->assertRedirect();

        $ids = Lecturer::whereHas('user', fn ($query) => $query->whereIn('email', ['created-lecturer-two@example.test', 'created-lecturer-three@example.test']))->pluck('employee_id');
        $this->assertCount(2, $ids->unique());
        $this->assertNotContains('STAFF-9999-999999', $ids->all());
        $this->assertNotContains('EMP-001', $ids->all());
    }

    public function test_foreign_department_and_tampered_university_are_rejected_or_ignored(): void
    {
        [$admin, $department] = $this->setupData();
        $foreignUniversity = University::create(['name' => 'Foreign University', 'code' => 'FOREIGN', 'status' => 'active']);
        $foreignDepartment = Department::create(['university_id' => $foreignUniversity->id, 'name' => 'Foreign Department', 'code' => 'FD']);
        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), $this->payload($foreignDepartment, 'foreign'))->assertSessionHasErrors('department_id');

        $payload = $this->payload($department, 'tampered') + ['university_id' => $foreignUniversity->id];
        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), $payload)->assertRedirect();
        $this->assertSame($admin->university_id, Lecturer::whereHas('user', fn ($query) => $query->where('email', 'created-lecturer-tampered@example.test'))->firstOrFail()->university_id);
    }

    public function test_lecturer_can_log_in_by_employee_id_and_course_assignment_still_works(): void
    {
        [$admin, $department] = $this->setupData();
        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), $this->payload($department, 'login'))->assertRedirect();
        $lecturer = Lecturer::whereHas('user', fn ($query) => $query->where('email', 'created-lecturer-login@example.test'))->firstOrFail();
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login'), ['identifier' => $lecturer->employee_id, 'password' => 'password123'])->assertRedirect(route('lecturer.dashboard'));

        $course = Course::create([
            'university_id' => $admin->university_id,
            'department_id' => $department->id,
            'code' => 'LECT-401',
            'name' => 'Lecturer Creation Course',
            'credits' => 3,
            'year' => '1',
            'semester' => '1',
            'academic_year' => now()->year . '-' . (now()->year + 1),
            'type' => 'core',
            'hours_per_week' => 3,
            'status' => 'active',
        ]);
        $this->actingAs($admin)->post(route('universityadmin.courses.assign-lecturer', $course), ['lecturer_id' => $lecturer->id])->assertRedirect();
        $this->assertSame($lecturer->id, $course->fresh()->lecturer_id);
    }

    public function test_unauthorized_roles_cannot_create_lecturers(): void
    {
        [$admin, $department] = $this->setupData();
        $student = User::whereHas('student')->firstOrFail();
        $this->actingAs($student)->post(route('universityadmin.lecturers.store'), $this->payload($department, 'blocked'))->assertForbidden();
        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), [])->assertSessionHasErrors(['name', 'email', 'password', 'department_id', 'employment_type']);
    }
}
