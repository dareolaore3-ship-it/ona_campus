<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_reaches_its_dashboard(): void
    {
        $routes = [
            Role::SUPER_ADMIN => 'superadmin.dashboard',
            Role::UNIVERSITY_ADMIN => 'universityadmin.dashboard',
            Role::PARENT => 'parent.dashboard',
            Role::STUDENT => 'student.dashboard',
            Role::LECTURER => 'lecturer.dashboard',
            Role::HOD => 'hod.dashboard',
            Role::FACULTY_OFFICER => 'faculty.officer.dashboard',
            Role::DEPARTMENT_OFFICER => 'department.officer.dashboard',
            Role::COMMUNITY_USER => 'community.dashboard',
        ];

        foreach ($routes as $slug => $route) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => ucfirst(str_replace('-', ' ', $slug)), 'is_active' => true]
            );
            $user = User::factory()->create(['role_id' => $role->id]);

            $this->actingAs($user)->get('/dashboard')->assertRedirect(route($route, absolute: false));
        }
    }

    public function test_roles_cannot_access_another_role_dashboard(): void
    {
        $studentRole = Role::firstOrCreate(
            ['slug' => Role::STUDENT],
            ['name' => 'Student', 'is_active' => true]
        );
        $student = User::factory()->create(['role_id' => $studentRole->id]);

        $this->actingAs($student)
            ->get(route('universityadmin.dashboard'))
            ->assertForbidden();
    }
}
