<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\Timetable;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableRuntimeAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_delete_and_refresh_timetable_entry(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $lecturer = Lecturer::where('university_id', $admin->university_id)->firstOrFail();
        $course = Course::create(['university_id' => $admin->university_id, 'department_id' => $lecturer->department_id, 'lecturer_id' => $lecturer->id, 'code' => 'TT 401', 'name' => 'Timetable Defense Course', 'credits' => 3, 'year' => '1', 'semester' => '1', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        $payload = [
            'course_id' => $course->id, 'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '11:00',
            'venue' => 'Defense Hall', 'academic_year' => now()->year . '-' . (now()->year + 1),
        ];

        $this->actingAs($admin)->post(route('universityadmin.timetable.store'), $payload)->assertRedirect();
        $entry = Timetable::where('course_id', $course->id)->where('venue', 'Defense Hall')->firstOrFail();
        $this->actingAs($admin)->get(route('universityadmin.timetable'))->assertOk()->assertSee('Defense Hall');
        $this->actingAs($admin)->put(route('universityadmin.timetable.update', $entry), array_merge($payload, ['venue' => 'Updated Hall', 'day' => 'Tuesday']))->assertRedirect();
        $this->assertDatabaseHas('timetables', ['id' => $entry->id, 'venue' => 'Updated Hall', 'day' => 'Tuesday']);
        $this->actingAs($admin)->delete(route('universityadmin.timetable.destroy', $entry))->assertRedirect();
        $this->assertDatabaseMissing('timetables', ['id' => $entry->id]);
    }

    public function test_admin_cannot_manipulate_another_university_timetable(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $otherUniversity = University::create(['name' => 'Other University', 'code' => 'OTHER', 'status' => 'active']);
        $otherCourse = Course::whereNot('university_id', $admin->university_id)->first();
        if (!$otherCourse) {
            $otherCourse = Course::create(['university_id' => $otherUniversity->id, 'code' => 'OTH 101', 'name' => 'Other Course', 'credits' => 3, 'year' => '1', 'semester' => '1', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        }
        $this->actingAs($admin)->post(route('universityadmin.timetable.store'), [
            'course_id' => $otherCourse->id, 'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '10:00',
            'venue' => 'Other Hall', 'academic_year' => now()->year . '-' . (now()->year + 1),
        ])->assertNotFound();
    }

    public function test_dropped_course_disappears_from_student_timetable(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::firstOrFail();
        $lecturer = Lecturer::where('university_id', $student->university_id)->firstOrFail();
        $course = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $lecturer->id, 'code' => 'DROP 401', 'name' => 'Droppable Timetable Course', 'credits' => 3,
            'year' => $student->year, 'semester' => $student->semester, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);
        $entry = Timetable::create(['course_id' => $course->id, 'lecturer_id' => $lecturer->id, 'department_id' => $student->department_id, 'year' => $student->year, 'semester' => $student->semester, 'academic_year' => now()->year . '-' . (now()->year + 1), 'day' => 'Wednesday', 'start_time' => '12:00', 'end_time' => '14:00', 'venue' => 'Drop Hall']);
        $enrollment = Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $student->semester, 'academic_year' => now()->year . '-' . (now()->year + 1), 'status' => 'enrolled', 'enrollment_date' => now()]);
        $this->actingAs($student->user)->get(route('student.timetable'))->assertOk()->assertSee('DROP 401');
        $this->actingAs($student->user)->post(route('student.enrollments.drop', $enrollment))->assertRedirect();
        $this->actingAs($student->user)->get(route('student.timetable'))->assertOk()->assertDontSee('DROP 401');
        $this->assertDatabaseHas('timetables', ['id' => $entry->id]);
    }

    public function test_timetable_session_must_match_selected_course(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $lecturer = Lecturer::where('university_id', $admin->university_id)->firstOrFail();
        $course = Course::create(['university_id' => $admin->university_id, 'department_id' => $lecturer->department_id, 'lecturer_id' => $lecturer->id, 'code' => 'TT 405', 'name' => 'Session Match Course', 'credits' => 3, 'year' => '1', 'semester' => '1', 'academic_year' => '2026-2027', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);

        $this->actingAs($admin)->post(route('universityadmin.timetable.store'), [
            'course_id' => $course->id, 'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '10:00', 'venue' => 'Mismatch Hall', 'academic_year' => '2027-2028',
        ])->assertSessionHasErrors('academic_year');
    }

    public function test_student_timetable_requires_matching_enrollment_semester_and_session(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::firstOrFail();
        $lecturer = Lecturer::where('university_id', $student->university_id)->firstOrFail();
        $session = now()->year . '-' . (now()->year + 1);
        $course = Course::create(['university_id' => $student->university_id, 'department_id' => $student->department_id, 'lecturer_id' => $lecturer->id, 'code' => 'TT 406', 'name' => 'Enrollment Match Course', 'credits' => 3, 'year' => $student->year, 'semester' => $student->semester, 'academic_year' => $session, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        Timetable::create(['course_id' => $course->id, 'lecturer_id' => $lecturer->id, 'department_id' => $student->department_id, 'year' => $student->year, 'semester' => $student->semester, 'academic_year' => $session, 'day' => 'Tuesday', 'start_time' => '10:00', 'end_time' => '11:00', 'venue' => 'Match Hall']);

        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturer->id, 'semester' => $student->semester === '1' ? '2' : '1', 'academic_year' => '1900-1901', 'status' => 'enrolled', 'enrollment_date' => now()]);
        $this->actingAs($student->user)->get(route('student.timetable'))->assertOk()->assertDontSee('TT 406');

        Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->update(['semester' => $course->semester, 'academic_year' => $session]);
        $this->actingAs($student->user)->get(route('student.timetable'))->assertOk()->assertSee('TT 406');
    }
}
