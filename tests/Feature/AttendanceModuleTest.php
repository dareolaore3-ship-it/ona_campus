<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private function academicSetup(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $lecturer = Lecturer::where('employee_id', 'EMP-001')->firstOrFail();
        $student = Student::where('department_id', $lecturer->department_id)->firstOrFail();
        $course = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $lecturer->id, 'code' => 'ATT 401', 'name' => 'Attendance Audit',
            'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
            'academic_year' => now()->year . '-' . (now()->year + 1), 'type' => 'core',
            'hours_per_week' => 3, 'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturer->id,
            'semester' => $course->semester, 'academic_year' => $course->academic_year,
            'status' => 'enrolled', 'enrollment_date' => now(),
        ]);

        return [$lecturer, $student, $course];
    }

    public function test_lecturer_can_mark_and_update_attendance_without_duplicates(): void
    {
        [$lecturer, $student, $course] = $this->academicSetup();
        $date = '2026-08-10';

        $payload = ['course_id' => $course->id, 'date' => $date, 'attendance' => [[
            'student_id' => $student->id, 'status' => 'present', 'remarks' => 'On time',
        ]]];
        $this->actingAs($lecturer->user)->get(route('lecturer.attendance', ['course' => $course->id, 'date' => $date]))
            ->assertOk()->assertSee($student->student_id);
        $this->actingAs($lecturer->user)->post(route('lecturer.attendance.store'), $payload)->assertRedirect();
        $this->assertDatabaseHas('attendance', ['student_id' => $student->id, 'course_id' => $course->id, 'date' => $date, 'status' => 'present']);

        $payload['attendance'][0]['status'] = 'late';
        $this->actingAs($lecturer->user)->post(route('lecturer.attendance.store'), $payload)->assertRedirect();
        $this->assertSame(1, Attendance::where('student_id', $student->id)->where('course_id', $course->id)->whereDate('date', $date)->count());
        $this->assertDatabaseHas('attendance', ['student_id' => $student->id, 'course_id' => $course->id, 'date' => $date, 'status' => 'late']);
    }

    public function test_mismatched_enrollment_and_unassigned_course_are_rejected(): void
    {
        [$lecturer, $student, $course] = $this->academicSetup();
        Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->update(['academic_year' => '1900-1901']);
        $payload = ['course_id' => $course->id, 'date' => '2026-08-10', 'attendance' => [['student_id' => $student->id, 'status' => 'absent']]];

        $this->actingAs($lecturer->user)->post(route('lecturer.attendance.store'), $payload)->assertStatus(422);
        $course->update(['lecturer_id' => null]);
        $this->actingAs($lecturer->user)->post(route('lecturer.attendance.store'), $payload)->assertForbidden();
    }

    public function test_student_attendance_is_private_and_empty_statistics_are_defined(): void
    {
        [$lecturer, $student, $course] = $this->academicSetup();
        $this->actingAs($student->user)->get(route('student.attendance'))->assertOk()->assertSee('No attendance');
        $this->assertSame(0, $student->fresh()->getAttendanceStats()['excused']);
    }

    public function test_student_cannot_see_another_students_attendance(): void
    {
        [$lecturer, $student, $course] = $this->academicSetup();
        $otherStudent = Student::where('id', '<>', $student->id)->firstOrFail();

        Attendance::create([
            'student_id' => $otherStudent->id,
            'course_id' => $course->id,
            'lecturer_id' => $lecturer->id,
            'date' => '2026-08-10',
            'status' => 'absent',
            'remarks' => 'PRIVATE-OTHER-STUDENT-ATTENDANCE',
            'marked_by' => 'lecturer',
            'marked_at' => now(),
        ]);

        $this->actingAs($student->user)
            ->get(route('student.attendance'))
            ->assertOk()
            ->assertDontSee('PRIVATE-OTHER-STUDENT-ATTENDANCE');
    }
}
