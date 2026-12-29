<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class TargetedDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_targeted_demo_seed_is_repeatable_and_links_administrator(): void
    {
        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));

        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $firstCounts = [
            'users' => \DB::table('users')->count(),
            'students' => \DB::table('students')->count(),
            'lecturers' => \DB::table('lecturers')->count(),
            'courses' => \DB::table('courses')->count(),
            'enrollments' => \DB::table('enrollments')->count(),
            'invoices' => \DB::table('invoices')->count(),
            'fee_payments' => \DB::table('fee_payments')->count(),
        ];
        $paymentBeforeRepeat = \DB::table('invoices')->where('number', 'DEMO-PAY-001')->first();

        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $this->assertSame($firstCounts, [
            'users' => \DB::table('users')->count(),
            'students' => \DB::table('students')->count(),
            'lecturers' => \DB::table('lecturers')->count(),
            'courses' => \DB::table('courses')->count(),
            'enrollments' => \DB::table('enrollments')->count(),
            'invoices' => \DB::table('invoices')->count(),
            'fee_payments' => \DB::table('fee_payments')->count(),
        ]);
        $paymentAfterRepeat = \DB::table('invoices')->where('number', 'DEMO-PAY-001')->first();
        $this->assertSame((array) $paymentBeforeRepeat, (array) $paymentAfterRepeat);

        $university = \DB::table('universities')->where('code', 'DEMO-INST')->firstOrFail();
        $admin = \DB::table('users')->where('email', 'demo.universityadmin@edusyn.com')->firstOrFail();
        $this->assertSame($admin->id, $university->admin_id);
        $this->assertSame('university-admin', \DB::table('roles')->where('id', $admin->role_id)->value('slug'));
        $this->assertDatabaseHas('parent_child_links', ['status' => 'approved']);
        $this->assertDatabaseHas('enrollments', ['status' => 'enrolled']);
        $this->assertDatabaseHas('lecturers', ['employee_id' => 'EMP-DEMO-001']);
        $this->assertDatabaseHas('students', ['student_id' => 'STU-2024-003']);
        $this->assertDatabaseHas('announcements', ['title' => 'DEMO: Welcome to the synthetic campus']);
        $this->assertDatabaseHas('discussions', ['title' => 'DEMO: Campus study discussion']);
        $courseCodes = ['DEMO-TT-101', 'DEMO-TT-102', 'DEMO-TT-103'];
        $demoCourses = \DB::table('courses')->whereIn('code', $courseCodes)->get();
        $this->assertSame($courseCodes, $demoCourses->sortBy('code')->pluck('code')->values()->all());
        $this->assertSame(1, $demoCourses->pluck('university_id')->unique()->count());
        $this->assertSame(3, \DB::table('timetables')->whereIn('course_id', $demoCourses->pluck('id'))->count());
        $this->assertSame(3, \DB::table('attendance')->where('student_id', \DB::table('students')->where('student_id', 'STU-2024-001')->value('id'))->count());
        $this->assertSame(1, \DB::table('courses')->where('code', 'DEMO-REG-104')->count());
        $this->assertDatabaseHas('invoices', ['number' => 'DEMO-PAY-001', 'source' => 'manual']);
    }

    public function test_existing_user_credentials_are_preserved(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $roleId = \DB::table('roles')->where('slug', 'student')->value('id');
        $hash = Hash::make(Str::random(32));
        \DB::table('users')->insert([
            'role_id' => $roleId,
            'name' => 'Existing Synthetic User',
            'email' => 'existing.synthetic@example.test',
            'password' => $hash,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);

        $this->assertSame($hash, \DB::table('users')->where('email', 'existing.synthetic@example.test')->value('password'));
    }

    public function test_missing_demo_password_fails_before_database_changes(): void
    {
        putenv('DEMO_SEED_PASSWORD');
        $this->expectException(\RuntimeException::class);
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $this->assertDatabaseCount('roles', 0);
    }
}
