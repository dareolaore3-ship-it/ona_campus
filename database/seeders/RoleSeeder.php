<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'System administrator with full access to all features and settings.',
                'permissions' => ['*'],
                'is_active' => true,
            ],
            [
                'name' => 'University Admin',
                'slug' => 'university-admin',
                'description' => 'University administrator responsible for managing students, lecturers, and departments.',
                'permissions' => [
                    'dashboard.view',
                    'students.manage',
                    'lecturers.manage',
                    'departments.manage',
                    'courses.manage',
                    'attendance.view',
                    'payments.view',
                    'announcements.manage',
                    'reports.view',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Lecturer',
                'slug' => 'lecturer',
                'description' => 'Teaching staff with access to courses, attendance, and result management.',
                'permissions' => [
                    'dashboard.view',
                    'courses.view',
                    'attendance.manage',
                    'results.manage',
                    'messages.send',
                    'community.participate',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Student',
                'slug' => 'student',
                'description' => 'Enrolled student with access to courses, results, and community features.',
                'permissions' => [
                    'dashboard.view',
                    'courses.view',
                    'courses.enroll',
                    'attendance.view',
                    'results.view',
                    'payments.view',
                    'community.participate',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Parent',
                'slug' => 'parent',
                'description' => 'Parent or guardian with access to child performance and communication features.',
                'permissions' => [
                    'dashboard.view',
                    'children.view',
                    'attendance.view',
                    'results.view',
                    'payments.view',
                    'messages.send',
                    'community.participate',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Community Member',
                'slug' => 'community-user',
                'description' => 'Community member with access to university discussion forums.',
                'permissions' => ['dashboard.view', 'community.participate'],
                'is_active' => true,
            ],
            [
                'name' => 'Head of Department', 'slug' => 'hod',
                'description' => 'Department academic lead.',
                'permissions' => ['dashboard.view', 'courses.manage', 'students.view', 'results.review', 'attendance.view'],
                'is_active' => true,
            ],
            [
                'name' => 'Faculty Officer', 'slug' => 'faculty-officer',
                'description' => 'Faculty administration officer.',
                'permissions' => ['dashboard.view', 'students.manage', 'courses.view', 'reports.view'],
                'is_active' => true,
            ],
            [
                'name' => 'Bursar / Finance Officer', 'slug' => 'bursar',
                'description' => 'Manages fee structures, invoices and verifies payments for one institution.',
                'permissions' => ['dashboard.view', 'finance.manage', 'reports.view'],
                'is_active' => true,
            ],
            [
                'name' => 'Registrar', 'slug' => 'registrar',
                'description' => 'Manages admissions, student records and course registration for one institution.',
                'permissions' => ['dashboard.view', 'admissions.manage', 'students.manage', 'registration.manage'],
                'is_active' => true,
            ],
            [
                'name' => 'Department Officer', 'slug' => 'department-officer',
                'description' => 'Department administration officer.',
                'permissions' => ['dashboard.view', 'students.manage', 'courses.view', 'attendance.view'],
                'is_active' => true,
            ],
        ];

        foreach ($roles as $role) {
            // Role definitions are shared application configuration. Insert
            // missing roles without overwriting existing permissions or status.
            Role::firstOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
