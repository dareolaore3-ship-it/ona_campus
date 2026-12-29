<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentDashboardIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_authenticated_student_and_current_courses_only(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $session = now()->year . '-' . (now()->year + 1);

        $valid = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'code' => 'DASH-CURRENT', 'name' => 'Dashboard Current Course', 'credits' => 3,
            'year' => $student->year, 'semester' => $student->semester, 'academic_year' => $session,
            'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $valid->id, 'semester' => $student->semester, 'academic_year' => $session, 'status' => 'enrolled']);

        $inactive = $valid->replicate();
        $inactive->code = 'DASH-INACTIVE';
        $inactive->name = 'Dashboard Inactive Course';
        $inactive->status = 'inactive';
        $inactive->save();
        Enrollment::create(['student_id' => $student->id, 'course_id' => $inactive->id, 'semester' => $student->semester, 'academic_year' => $session, 'status' => 'enrolled']);

        $old = $valid->replicate();
        $old->code = 'DASH-OLD';
        $old->name = 'Dashboard Old Course';
        $old->academic_year = '1900-1901';
        $old->save();
        Enrollment::create(['student_id' => $student->id, 'course_id' => $old->id, 'semester' => $student->semester, 'academic_year' => '1900-1901', 'status' => 'enrolled']);

        $this->actingAs($student->user)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Current Course')
            ->assertDontSee('Dashboard Inactive Course')
            ->assertDontSee('Dashboard Old Course');
    }

    public function test_dashboard_does_not_accept_student_identity_parameters(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $other = Student::where('id', '!=', $student->id)->firstOrFail();

        $this->actingAs($student->user)->get(route('student.dashboard', [
            'student_id' => $other->id,
            'user_id' => $other->user_id,
            'university_id' => $other->university_id,
        ]))->assertOk()->assertSee($student->user->name);
    }

    public function test_demo_students_registered_courses_appear_on_dashboard_and_match_courses_page(): void
    {
        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationEnrollmentSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();

        $dashboard = $this->actingAs($student->user)->get(route('student.dashboard'));
        $dashboard->assertOk()
            ->assertSee('Academic Foundations')
            ->assertSee('Applied Computing')
            ->assertSee('Research Methods')
            ->assertDontSee('You are not enrolled in any courses yet');

        $this->actingAs($student->user)->get(route('student.courses'))
            ->assertOk()
            ->assertSee('Academic Foundations')
            ->assertSee('Applied Computing')
            ->assertSee('Research Methods');
    }
}
