<?php

namespace Tests\Feature\Platform;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Notification;
use App\Models\Role;
use App\Models\Student;
use App\Models\Timetable;
use App\Services\Academic\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class AttendanceAndTimetableTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function openRegister(array $a, string $date): AttendanceSession
    {
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.registers.open', $a['course']), ['date' => $date])->assertRedirect();

        return AttendanceSession::where('course_id', $a['course']->id)->whereDate('date', $date)->firstOrFail();
    }

    public function test_lecturer_marks_a_register_and_corrections_are_audited(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->enrol($a['student'], $a['course']);
        $session = $this->openRegister($a, now()->subDay()->toDateString());
        $this->get(route('lecturer.registers.show', $session))->assertOk()->assertSee($a['student']->student_id);

        $this->post(route('lecturer.registers.mark', $session), ['statuses' => [$a['student']->id => 'late']])->assertSessionHas('success');
        $record = Attendance::firstOrFail();
        $this->assertSame('late', $record->status);
        $this->assertNotNull($session->fresh()->closed_at);

        // A closed register cannot be re-marked; corrections need a reason.
        $this->post(route('lecturer.registers.mark', $session), ['statuses' => [$a['student']->id => 'present']])->assertSessionHasErrors('statuses');
        $this->post(route('lecturer.attendance.correct', $record), ['status' => 'present', 'reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('lecturer.attendance.correct', $record), ['status' => 'present', 'reason' => 'Arrived on time, misread'])->assertSessionHas('success');
        $this->assertSame('present', $record->fresh()->status);
        $this->assertDatabaseHas('attendance_corrections', ['attendance_id' => $record->id, 'old_status' => 'late', 'new_status' => 'present']);
        $this->assertTrue(ActivityLog::where('action', 'attendance.corrected')->exists());

        $this->actingAs($a['admin'])->get(route('universityadmin.attendance.report', ['course' => $a['course']->id, 'academic_year' => $this->year(), 'semester' => '1']))->assertOk()->assertSee('100%');
        $this->get(route('universityadmin.attendance.report', ['course' => $a['course']->id, 'academic_year' => $this->year(), 'semester' => '1', 'format' => 'csv']))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_only_registered_students_can_be_marked_and_only_by_the_course_lecturer(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->enrol($a['student'], $a['course']);
        $outsider = Student::create(['user_id' => $this->makeUser(Role::STUDENT, $a['institution'])->id, 'university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'student_id' => 'STU-AAA-002', 'year' => '1', 'semester' => '1']);
        $session = $this->openRegister($a, now()->toDateString());
        $this->post(route('lecturer.registers.mark', $session), ['statuses' => [$outsider->id => 'present']])->assertSessionHasErrors('statuses');
        $this->assertDatabaseCount('attendance', 0);
        $this->actingAs($b['lecturer']->user)->get(route('lecturer.registers.show', $session))->assertNotFound();
        $this->actingAs($b['lecturer']->user)->post(route('lecturer.registers.open', $a['course']), ['date' => now()->toDateString()])->assertNotFound();
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.registers.open', $a['course']), ['date' => now()->addDay()->toDateString()])->assertSessionHasErrors('date');
    }

    public function test_percentages_exclude_excused_and_low_attendance_alerts_once_including_guardians(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->enrol($a['student'], $a['course']);
        $this->linkParent($a['parent'], $a['student']);
        foreach (['absent', 'absent', 'excused', 'present'] as $i => $status) {
            $session = $this->openRegister($a, now()->subDays(10 - $i)->toDateString());
            $this->post(route('lecturer.registers.mark', $session), ['statuses' => [$a['student']->id => $status]]);
        }
        $summary = app(AttendanceService::class)->summary($a['student'], $a['course']->id);
        $this->assertSame(33.3, $summary['percentage'], '1 attended of 3 counted (excused excluded).');
        $this->assertSame(1, Notification::where('user_id', $a['student']->user_id)->where('category', 'attendance')->count(), 'Alert is de-duplicated per course and term.');
        $this->assertSame(1, Notification::where('user_id', $a['parent']->user_id)->where('category', 'attendance')->count());
        $this->actingAs($a['student']->user)->get(route('student.attendance.summary'))->assertOk()->assertSee('33.3%');
    }

    public function test_timetable_clashes_are_detected_inside_one_institution_only(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $year = $this->year();
        $slot = ['day' => 'Monday', 'start_time' => '09:00', 'end_time' => '11:00', 'venue' => 'Hall 1', 'academic_year' => $year];
        $this->actingAs($a['admin'])->post(route('universityadmin.timetable.store'), $slot + ['course_id' => $a['course']->id])->assertRedirect();
        // Same venue and time at ANOTHER institution is fine (the old check blocked it).
        $this->actingAs($b['admin'])->post(route('universityadmin.timetable.store'), $slot + ['course_id' => $b['course']->id])->assertRedirect();
        $this->assertSame(2, Timetable::count());

        $other = $this->extraCourse($a, 'OTH'); // same lecturer and same level as the first course
        $this->actingAs($a['admin'])->post(route('universityadmin.timetable.store'), array_merge($slot, ['venue' => 'Hall 9', 'start_time' => '10:00', 'end_time' => '12:00', 'course_id' => $other->id]))->assertSessionHasErrors('timetable');

        // Exams clash by date, not weekday.
        $exam = ['entry_type' => 'exam', 'exam_date' => now()->addMonth()->toDateString(), 'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'Exam Hall', 'academic_year' => $year];
        $this->post(route('universityadmin.timetable.store'), $exam + ['course_id' => $a['course']->id])->assertRedirect();
        $this->post(route('universityadmin.timetable.store'), $exam + ['course_id' => $other->id])->assertSessionHasErrors('timetable');
        $this->post(route('universityadmin.timetable.store'), array_merge($exam, ['exam_date' => now()->addMonth()->addDay()->toDateString()]) + ['course_id' => $other->id])->assertRedirect();
    }
}
