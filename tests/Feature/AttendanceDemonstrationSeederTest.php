<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceDemonstrationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_attendance_is_idempotent_and_visible_through_existing_scopes(): void
    {
        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationAttendanceSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationAttendanceSeeder::class);

        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $lecturer = User::where('email', 'demo.lecturer@edusyn.com')->firstOrFail();
        $admin = User::where('email', 'demo.universityadmin@edusyn.com')->firstOrFail();

        $this->assertSame(3, Attendance::where('student_id', $student->id)->count());
        $this->assertSame(3, Attendance::where('student_id', $student->id)->get()->unique(fn ($record) => $record->course_id . '|' . $record->date)->count());
        $this->assertSame(2, Attendance::where('status', 'present')->where('student_id', $student->id)->count());
        $this->assertSame(1, Attendance::where('status', 'absent')->where('student_id', $student->id)->count());

        $this->actingAs($lecturer)->get(route('lecturer.attendance', ['date' => now()->subDay()->toDateString()]))->assertOk()->assertSee('Academic Foundations')->assertSee($student->user->name);
        $this->actingAs($student->user)->get(route('student.attendance'))->assertOk()->assertSee('Academic Foundations')->assertSee('Applied Computing');
        $this->actingAs($admin)->get(route('universityadmin.attendance', ['date' => now()->subDay()->toDateString()]))->assertOk()->assertSee($student->user->name);
    }
}
