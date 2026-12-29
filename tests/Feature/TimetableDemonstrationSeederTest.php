<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TimetableDemonstrationSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): void
    {
        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationTimetableSeeder::class);
    }

    public function test_demo_timetable_is_deterministic_and_visible_to_admin_lecturer_and_enrolled_student(): void
    {
        $this->seedDemo();
        $this->seed(\Database\Seeders\DemonstrationTimetableSeeder::class);
        $admin = User::where('email', 'demo.universityadmin@edusyn.com')->firstOrFail();
        $lecturer = User::where('email', 'demo.lecturer@edusyn.com')->firstOrFail();
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();

        $this->assertSame(3, Timetable::whereHas('course', fn ($query) => $query->where('university_id', $admin->university_id)->where('code', 'like', 'DEMO-TT-%'))->count());
        $this->actingAs($admin)->get(route('universityadmin.timetable'))->assertOk()->assertSee('Academic Foundations')->assertSee('Lecture Hall A');
        $this->actingAs($lecturer)->get(route('lecturer.timetable'))->assertOk()->assertSee('DEMO-TT-101')->assertSee('DEMO-TT-102');
        $this->actingAs($student->user)->get(route('student.timetable'))->assertOk()->assertSee('DEMO-TT-101')->assertSee('DEMO-TT-102')->assertSee('DEMO-TT-103');
    }

    public function test_dropped_demo_enrollment_disappears_and_entries_are_conflict_free(): void
    {
        $this->seedDemo();
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $enrollment = Enrollment::where('student_id', $student->id)->whereHas('course', fn ($query) => $query->where('code', 'DEMO-TT-102'))->firstOrFail();
        $this->actingAs($student->user)->post(route('student.enrollments.drop', $enrollment))->assertRedirect();
        $this->actingAs($student->user)->get(route('student.timetable'))->assertOk()->assertDontSee('DEMO-TT-102')->assertSee('DEMO-TT-101');

        $entries = Timetable::whereHas('course', fn ($query) => $query->where('code', 'like', 'DEMO-TT-%'))->get();
        $this->assertCount(3, $entries->unique('course_id'));
        $this->assertSame(3, $entries->unique(fn ($entry) => $entry->day . '|' . $entry->start_time . '|' . $entry->venue)->count());
    }
}
