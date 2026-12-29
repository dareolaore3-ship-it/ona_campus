<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuntimeRoleAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_roles_can_login_render_dashboard_and_logout(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $university = University::firstOrFail();
        foreach ([Role::HOD, Role::FACULTY_OFFICER, Role::DEPARTMENT_OFFICER] as $slug) {
            // The demo seeder provides these accounts; create them only if it did not.
            if (! User::where('email', $slug . '@edusync.com')->exists()) {
                User::factory()->create([
                    'role_id' => Role::where('slug', $slug)->value('id'),
                    'university_id' => $university->id,
                    'email' => $slug . '@edusync.com',
                ]);
            }
        }

        $dashboardRoutes = [
            'admin@edusync.com' => 'superadmin.dashboard',
            'university@edusync.com' => 'universityadmin.dashboard',
            'parent@edusync.com' => 'parent.dashboard',
            'student@edusync.com' => 'student.dashboard',
            'lecturer@edusync.com' => 'lecturer.dashboard',
            'hod@edusync.com' => 'hod.dashboard',
            'faculty-officer@edusync.com' => 'faculty.officer.dashboard',
            'department-officer@edusync.com' => 'department.officer.dashboard',
        ];

        $navigationRoutes = [
            'admin@edusync.com' => ['superadmin.universities', 'superadmin.users', 'superadmin.activity-logs', 'superadmin.settings', 'superadmin.reports'],
            'university@edusync.com' => ['universityadmin.students', 'universityadmin.lecturers', 'universityadmin.departments', 'universityadmin.courses', 'universityadmin.attendance', 'universityadmin.payments', 'universityadmin.announcements', 'universityadmin.communications'],
            'parent@edusync.com' => ['parent.attendance-reports', 'parent.fee-tracking', 'parent.notifications', 'parent.teacher-communication', 'parent.community', 'parent.profile', 'parent.academic-progress'],
            'student@edusync.com' => ['student.courses', 'student.attendance', 'student.results', 'student.timetable', 'student.payments', 'student.profile', 'student.notifications', 'student.community', 'student.gpa-analytics'],
            'lecturer@edusync.com' => ['lecturer.courses', 'lecturer.attendance', 'lecturer.messages'],
        ];

        foreach ($dashboardRoutes as $email => $route) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'password',
            ])->assertRedirect(route($route, absolute: false));

            $this->get('/dashboard')->assertRedirect(route($route, absolute: false));
            $this->get(route($route, absolute: false))->assertOk();
            foreach ($navigationRoutes[$email] ?? [] as $navigationRoute) {
                $this->get(route($navigationRoute, absolute: false))->assertOk();
            }
            $this->post('/logout')->assertRedirect('/');
        }
    }

    public function test_role_protection_rejects_other_role_dashboard(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = User::factory()->create([
            'role_id' => Role::where('slug', Role::STUDENT)->value('id'),
        ]);

        $this->actingAs($user)
            ->get(route('universityadmin.dashboard', absolute: false))
            ->assertForbidden();
    }
}
