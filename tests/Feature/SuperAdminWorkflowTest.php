<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_access_super_admin_routes(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $routes = [
            ['university@edusync.com', 'get', route('superadmin.universities')],
            ['student@edusync.com', 'post', route('superadmin.settings.update')],
            ['lecturer@edusync.com', 'get', route('superadmin.users')],
            ['parent@edusync.com', 'get', route('superadmin.settings')],
        ];

        foreach ($routes as [$email, $method, $url]) {
            $response = $this->actingAs(User::where('email', $email)->firstOrFail())->{$method}($url);
            $response->assertForbidden();
        }

        $this->actingAs(User::where('email', 'admin@edusync.com')->firstOrFail())
            ->get(route('superadmin.universities'))->assertOk();
    }

    public function test_super_admin_can_create_edit_and_toggle_university_status(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'admin@edusync.com')->firstOrFail();

        $this->actingAs($admin)->post(route('superadmin.universities.store'), [
            'name' => 'Security University', 'code' => 'SEC-UNI', 'status' => 'active',
        ])->assertRedirect();
        $university = University::where('code', 'SEC-UNI')->firstOrFail();

        $this->actingAs($admin)->put(route('superadmin.universities.update', $university), [
            'name' => 'Updated Security University', 'code' => 'SEC-UNI', 'status' => 'inactive',
        ])->assertRedirect();
        $this->assertDatabaseHas('universities', ['id' => $university->id, 'name' => 'Updated Security University', 'status' => 'inactive']);
    }

    public function test_duplicate_codes_and_invalid_admin_assignments_are_rejected(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'admin@edusync.com')->firstOrFail();
        $universityAdmin = User::where('email', 'university@edusync.com')->firstOrFail();
        $before = University::count();

        $this->actingAs($admin)->post(route('superadmin.universities.store'), [
            'name' => 'Duplicate Code', 'code' => 'DEMO-UNI', 'status' => 'active',
        ])->assertSessionHasErrors('code');
        $this->assertSame($before, University::count());

        $this->actingAs($admin)->post(route('superadmin.universities.store'), [
            'name' => 'Invalid Admin', 'code' => 'INVALID-ADMIN', 'status' => 'active', 'admin_id' => $universityAdmin->id,
        ])->assertStatus(422);
        $this->assertDatabaseMissing('universities', ['code' => 'INVALID-ADMIN']);
    }

    public function test_university_admin_cannot_assign_foreign_department(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $otherUniversity = University::create(['name' => 'Other University', 'code' => 'OTHER-SUPER', 'status' => 'active']);
        $foreignDepartment = Department::create(['university_id' => $otherUniversity->id, 'name' => 'Foreign Department', 'code' => 'FD']);

        $this->actingAs($admin)->post(route('universityadmin.students.store'), [
            'name' => 'Foreign Department Student', 'email' => 'foreign-dept@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
            'department_id' => $foreignDepartment->id, 'year' => '1', 'semester' => '1',
        ])->assertRedirect()->assertSessionHasErrors([
            'department_id' => 'The selected department id is invalid.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'foreign-dept@example.com']);
    }
}
