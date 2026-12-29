<?php

namespace Tests\Feature\Auth;

use App\Models\Department;
use App\Models\Lecturer;
use App\Models\ParentModel;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRolesAndIdentifiersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_parent_and_community_accounts_with_safe_roles(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $institution = \App\Models\University::create(['name' => 'Registration Test Institution', 'code' => 'REG-T', 'status' => 'active']);

        $this->post('/register', [
            'university_id' => $institution->id, 'privacy_consent' => '1',
            'name' => 'A Parent', 'email' => 'parent-new@example.com',
            'password' => 'password', 'password_confirmation' => 'password', 'role' => 'parent',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame(Role::PARENT, User::where('email', 'parent-new@example.com')->first()->role->slug);
        $this->assertMatchesRegularExpression('/^PAR-\d{4}-\d{6}$/', ParentModel::whereHas('user', fn ($q) => $q->where('email', 'parent-new@example.com'))->first()->parent_id);
        $this->post('/logout');

        $this->post('/register', [
            'privacy_consent' => '1',
            'name' => 'A Community Member', 'email' => 'community-new@example.com',
            'password' => 'password', 'password_confirmation' => 'password', 'role' => 'community-user',
        ])->assertRedirect(route('dashboard', absolute: false));

        $community = User::where('email', 'community-new@example.com')->first();
        $this->assertSame(Role::COMMUNITY_USER, $community->role->slug);
        $this->assertNull($community->getAttribute('institutional_id'));
        $this->assertNotNull($community->privacy_accepted_at);
    }

    public function test_public_registration_rejects_privileged_roles(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        foreach (['student', 'lecturer', 'university-admin', 'super-admin'] as $role) {
            $email = $role . '@example.com';
            $this->post('/register', [
                'name' => 'Unsafe User', 'email' => $email,
                'password' => 'password', 'password_confirmation' => 'password', 'role' => $role,
            ])->assertSessionHasErrors('role');
            $this->assertFalse(User::where('email', $email)->exists());
        }
    }

    public function test_university_admin_creation_generates_student_and_staff_ids(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->first();
        $department = Department::first();

        $this->actingAs($admin)->post(route('universityadmin.students.store'), [
            'name' => 'Generated Student', 'email' => 'generated.student@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
            'department_id' => $department->id, 'year' => '1', 'semester' => '1',
        ])->assertRedirect();
        $this->assertMatchesRegularExpression('/^STU-\d{4}-\d{6}$/', Student::whereHas('user', fn ($q) => $q->where('email', 'generated.student@example.com'))->first()->student_id);

        $this->actingAs($admin)->post(route('universityadmin.lecturers.store'), [
            'name' => 'Generated Lecturer', 'email' => 'generated.lecturer@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
            'department_id' => $department->id, 'employment_type' => 'full_time',
        ])->assertRedirect();
        $this->assertMatchesRegularExpression('/^STAFF-\d{4}-\d{6}$/', Lecturer::whereHas('user', fn ($q) => $q->where('email', 'generated.lecturer@example.com'))->first()->employee_id);
    }

    public function test_users_can_log_in_with_persisted_account_identifiers(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $this->post('/login', ['identifier' => $student->student_id, 'password' => 'password'])
            ->assertRedirect(route('student.dashboard', absolute: false));
        $this->post('/logout');
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $this->post('/login', ['identifier' => $parent->parent_id, 'password' => 'password'])
            ->assertRedirect(route('parent.dashboard', absolute: false));
    }

    public function test_all_supported_login_identifiers_and_invalid_identifier(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        foreach ([
            ['parent@edusync.com', 'parent.dashboard'],
            ['PAR-2024-001', 'parent.dashboard'],
            ['STU-2024-001', 'student.dashboard'],
            ['EMP-001', 'lecturer.dashboard'],
        ] as [$identifier, $route]) {
            $this->post('/login', ['identifier' => $identifier, 'password' => 'password'])
                ->assertRedirect(route($route, absolute: false));
            $this->post('/logout');
        }

        $this->post('/login', ['identifier' => 'not-an-account', 'password' => 'password'])
            ->assertSessionHasErrors(['identifier' => 'The email, account ID, or password provided is incorrect.']);
    }
}
