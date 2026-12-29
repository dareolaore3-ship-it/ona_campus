<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Idempotent coordinator for the synthetic demonstration environment.
 *
 * This seeder deliberately requires DEMO_SEED_PASSWORD from the environment;
 * no usable password is embedded in source control or command output.
 */
final class TargetedDemoSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        $password = (string) env('DEMO_SEED_PASSWORD');
        if (strlen($password) < 12) {
            throw new RuntimeException('DEMO_SEED_PASSWORD must be set and contain at least 12 characters.');
        }

        DB::transaction(function () use ($password): void {
            $this->call(RoleSeeder::class);

            // Synthetic demonstration institution, located by code (never by a
            // hard-coded primary key) and created when missing.
            $university = $this->demoInstitution();
            $department = $this->demoDepartment($university->id);

            $this->user('demo.superadmin@edusyn.com', 'Demo Super Administrator', 'super-admin', null, $password);
            $universityAdmin = $this->user('demo.universityadmin@edusyn.com', 'Demo University Administrator', 'university-admin', $university->id, $password);
            $this->user('demo.lecturer@edusyn.com', 'Demo Lecturer', 'lecturer', $university->id, $password, $department->id);

            $currentAdmin = $university->admin_id
                ? DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')
                    ->where('users.id', $university->admin_id)->first(['users.id', 'users.university_id', 'users.is_active', 'roles.slug'])
                : null;
            $currentAdminIsValid = $currentAdmin
                && $currentAdmin->slug === 'university-admin'
                && (int) $currentAdmin->university_id === (int) $university->id
                && (bool) $currentAdmin->is_active;
            if ($university->admin_id !== null && !$currentAdminIsValid) {
                throw new RuntimeException('The demo institution already has an invalid administrator mapping; refusing to replace it.');
            }
            if ($university->admin_id === null) {
                DB::table('universities')->where('id', $university->id)
                    ->whereNull('admin_id')
                    ->update(['admin_id' => $universityAdmin->id, 'updated_at' => now()]);
            }

            $lecturer = $this->lecturer($university->id, $department->id, $universityAdmin->id);
            $students = $this->students($university->id, $department->id, $password);
            $parent = $this->parent($university->id, $password);

            foreach (array_slice($students, 0, 2) as $student) {
                if (!DB::table('parent_child_links')->where(['parent_id' => $parent->id, 'student_id' => $student->id])->exists()) {
                    DB::table('parent_child_links')->insert(['parent_id' => $parent->id, 'student_id' => $student->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now(), 'rejected_at' => null, 'created_at' => now(), 'updated_at' => now()]);
                }
            }

            $this->call(DemonstrationTimetableSeeder::class);
            $this->call(DemonstrationEnrollmentSeeder::class);
            $this->call(DemonstrationAttendanceSeeder::class);
            $this->call(DemonstrationResultsSeeder::class);
            $this->call(DemonstrationPaymentSeeder::class);
            $this->community($university->id, $universityAdmin->id, $students[0]->user_id, $parent->user_id);
        });
    }

    private function user(string $email, string $name, string $role, ?int $universityId, string $password, ?int $departmentId = null): object
    {
        $roleId = DB::table('roles')->where('slug', $role)->value('id');
        $existing = DB::table('users')->where('email', $email)->first();
        if ($existing) {
            $existingRole = DB::table('roles')->where('id', $existing->role_id)->value('slug');
            if ($existingRole !== $role || (int) ($existing->university_id ?? 0) !== (int) ($universityId ?? 0)) {
                throw new RuntimeException("Synthetic demo identity is already used with incompatible ownership: {$email}.");
            }
            return $existing;
        }

        $id = DB::table('users')->insertGetId([
            'role_id' => $roleId, 'university_id' => $universityId, 'department_id' => $departmentId,
            'name' => $name, 'email' => $email, 'password' => Hash::make($password), 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return DB::table('users')->find($id);
    }

    private function lecturer(int $universityId, int $departmentId, int $fallbackUserId): object
    {
        $user = DB::table('users')->where('email', 'lecturer@edusyn.com')->first();
        if (!$user || (int) $user->university_id !== $universityId) {
            $user = DB::table('users')->where('email', 'demo.lecturer@edusyn.com')->first();
        }
        if (!$user) {
            throw new RuntimeException('No compatible lecturer account is available for the demonstration.');
        }
        $lecturer = DB::table('lecturers')->where('employee_id', 'EMP-DEMO-001')->first();
        $existingProfile = DB::table('lecturers')->where('user_id', $user->id)->first();
        if ($existingProfile && (int) $existingProfile->university_id === $universityId && (int) $existingProfile->department_id === $departmentId) {
            return $existingProfile;
        }
        if ($lecturer) {
            if ((int) $lecturer->university_id !== $universityId || (int) $lecturer->department_id !== $departmentId) {
                throw new RuntimeException('Synthetic lecturer has conflicting university or department ownership.');
            }
            return $lecturer;
        }
        $id = DB::table('lecturers')->insertGetId([
            'user_id' => $user->id ?: $fallbackUserId, 'university_id' => $universityId, 'department_id' => $departmentId,
            'employee_id' => 'EMP-DEMO-001', 'qualification' => 'Synthetic Ph.D. demonstration profile',
            'specialization' => 'Demonstration Computing', 'employment_type' => 'full_time',
            'joining_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        return DB::table('lecturers')->find($id);
    }

    private function students(int $universityId, int $departmentId, string $password): array
    {
        $students = [];
        foreach (['001', '002', '003'] as $number) {
            $email = "demo.student{$number}@edusyn.com";
            $user = $this->user($email, "Demo Student {$number}", 'student', $universityId, $password, $departmentId);
            $student = DB::table('students')->where('student_id', "STU-2024-{$number}")->first();
            if (!$student) {
                $id = DB::table('students')->insertGetId([
                    'user_id' => $user->id, 'university_id' => $universityId, 'department_id' => $departmentId,
                    'student_id' => "STU-2024-{$number}", 'year' => '1', 'semester' => '1',
                    'enrollment_status' => 'active', 'enrollment_date' => now()->toDateString(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $student = DB::table('students')->find($id);
            }
            $students[] = $student;
        }
        return $students;
    }

    private function parent(int $universityId, string $password): object
    {
        $user = $this->user('demo.parent@edusyn.com', 'Demo Parent', 'parent', $universityId, $password);
        $parent = DB::table('parents')->where('user_id', $user->id)->first();
        if ($parent) return $parent;
        $id = DB::table('parents')->insertGetId([
            'user_id' => $user->id, 'parent_id' => 'PAR-DEMO-001', 'relationship' => 'guardian',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return DB::table('parents')->find($id);
    }

    private function community(int $universityId, int $adminId, int $studentId, int $parentId): void
    {
        if (!DB::table('announcements')->where('title', 'DEMO: Welcome to the synthetic campus')->exists()) {
            DB::table('announcements')->insert(['user_id' => $adminId, 'university_id' => $universityId, 'title' => 'DEMO: Welcome to the synthetic campus', 'content' => 'Synthetic announcement for demonstration only.', 'type' => 'general', 'target_audience' => 'all', 'priority' => 'normal', 'status' => 'published', 'publish_at' => now(), 'views' => 0, 'is_featured' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        if (!DB::table('messages')->where(['sender_id' => $parentId, 'receiver_id' => $studentId, 'subject' => 'DEMO: Welcome'])->exists()) {
            DB::table('messages')->insert(['sender_id' => $parentId, 'receiver_id' => $studentId, 'subject' => 'DEMO: Welcome', 'content' => 'Synthetic message for demonstration only.', 'type' => 'direct', 'is_read' => false, 'is_archived' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        if (!DB::table('notifications')->where(['user_id' => $studentId, 'title' => 'DEMO: Welcome notification'])->exists()) {
            DB::table('notifications')->insert(['user_id' => $studentId, 'title' => 'DEMO: Welcome notification', 'message' => 'Synthetic notification for demonstration only.', 'type' => 'info', 'channel' => 'in_app', 'is_read' => false, 'sender_id' => $adminId, 'category' => 'academic', 'created_at' => now(), 'updated_at' => now()]);
        }
        if (!DB::table('discussions')->where(['user_id' => $studentId, 'title' => 'DEMO: Campus study discussion'])->exists()) {
            DB::table('discussions')->insert(['user_id' => $studentId, 'title' => 'DEMO: Campus study discussion', 'content' => 'Synthetic community discussion for demonstration only.', 'category' => 'academic', 'status' => 'active', 'is_pinned' => false, 'is_announcement' => false, 'views' => 0, 'replies_count' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function demoInstitution(): object
    {
        $query = fn () => DB::table('universities')->where('code', 'DEMO-INST')->whereNull('deleted_at')->first();
        $university = $query();

        if (! $university) {
            DB::table('universities')->insert([
                'name' => 'Demo Institution (synthetic data)', 'code' => 'DEMO-INST', 'type' => 'university', 'slug' => 'demo-institution',
                'description' => 'Synthetic demonstration institution. Contains no real people.', 'country' => 'Nigeria',
                'status' => 'active', 'parent_access_policy' => 'student_consent', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $university = $query();
        }

        if ($university->status !== 'active') {
            throw new RuntimeException('The demo institution (DEMO-INST) exists but is not active.');
        }

        return $university;
    }

    private function demoDepartment(int $universityId): object
    {
        $query = fn () => DB::table('departments')->where('university_id', $universityId)->where('code', 'CS-DEMO')->first();
        $department = $query();

        if (! $department) {
            DB::table('departments')->insert([
                'university_id' => $universityId, 'name' => 'Computer Science', 'code' => 'CS-DEMO',
                'description' => 'Synthetic demonstration department', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $department = $query();
        }

        if (! $department->is_active) {
            throw new RuntimeException('The demo department (CS-DEMO) exists but is inactive.');
        }

        return $department;
    }
}
