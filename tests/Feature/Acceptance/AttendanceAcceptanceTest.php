<?php

namespace Tests\Feature\Acceptance;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ParentChildLink;
use App\Models\Role;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AssertsDenied;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** (b) Assigned lecturer marks attendance; student and verified parent see it; corrections are audited. */
class AttendanceAcceptanceTest extends TestCase
{
    use AssertsDenied, BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function register(array $a, string $date, array $statuses): AttendanceSession
    {
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.registers.open', $a['course']), ['date' => $date])->assertRedirect();
        $session = AttendanceSession::where('course_id', $a['course']->id)->whereDate('date', $date)->firstOrFail();
        $this->post(route('lecturer.registers.mark', $session), ['statuses' => $statuses])->assertSessionHasNoErrors();

        return $session;
    }

    public function test_marked_attendance_is_saved_and_reaches_student_verified_parent_and_report(): void
    {
        $a = $this->makeInstitution('AAA');
        $second = Student::create(['user_id' => $this->makeUser(Role::STUDENT, $a['institution'])->id, 'university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'student_id' => 'STU-AAA-002', 'year' => '1', 'semester' => '1']);
        $this->enrol($a['student'], $a['course']);
        $this->enrol($second, $a['course']);
        $sid = $a['student']->id;

        $this->register($a, now()->subDays(3)->toDateString(), [$sid => 'present', $second->id => 'absent']);
        $this->register($a, now()->subDays(2)->toDateString(), [$sid => 'late', $second->id => 'absent']);
        $this->register($a, now()->subDays(1)->toDateString(), [$sid => 'absent', $second->id => 'excused']);
        $this->register($a, now()->toDateString(), [$sid => 'excused', $second->id => 'present']);

        $this->assertSame(4, Attendance::where('student_id', $sid)->count());
        $this->assertDatabaseHas('attendance', ['student_id' => $sid, 'status' => 'late', 'course_id' => $a['course']->id]);

        // Student: present + late of present + late + absent = 2 of 3; excused left out.
        $this->actingAs($a['student']->user)->get(route('student.attendance.summary'))->assertOk()->assertSee('66.7%');

        // Parent before verification: approved by the student but not verified by the institution -> no access.
        $link = ParentChildLink::create(['parent_id' => $a['parent']->id, 'student_id' => $sid, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now()]);
        $this->actingAs($a['parent']->user)->get(route('parent.attendance-reports', ['student_id' => $sid]))->assertForbidden();
        $this->get(route('parent.children.performance', $a['student']))->assertForbidden();

        // After verification the parent sees the same percentage the student sees.
        $link->update(['verified_at' => now(), 'verified_by' => $a['admin']->id]);
        $this->get(route('parent.attendance-reports', ['student_id' => $sid]))->assertOk()->assertSee('66.7%');
        // But never another student's record.
        $this->get(route('parent.attendance-reports', ['student_id' => $second->id]))->assertForbidden();

        // Admin report: per-student % for the course, lowest first, with the low-attendance threshold.
        $this->actingAs($a['admin'])->get(route('universityadmin.attendance.report', ['course' => $a['course']->id, 'academic_year' => $this->year(), 'semester' => '1']))
            ->assertOk()->assertSee('66.7%')->assertSee('33.3%');
        $csv = $this->get(route('universityadmin.attendance.report', ['course' => $a['course']->id, 'academic_year' => $this->year(), 'semester' => '1', 'format' => 'csv']))->streamedContent();
        $this->assertStringContainsString('STU-AAA-002', $csv);
        $this->assertStringContainsString('33.3', $csv);
    }

    public function test_unassigned_lecturer_is_forbidden_and_edits_need_a_reason_that_is_audited(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->enrol($a['student'], $a['course']);
        $session = $this->register($a, now()->subDay()->toDateString(), [$a['student']->id => 'absent']);
        $record = Attendance::firstOrFail();

        $otherUser = $this->makeUser(Role::LECTURER, $a['institution']);
        \App\Models\Lecturer::create(['user_id' => $otherUser->id, 'university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'employee_id' => 'EMP-AAA-9']);
        $this->actingAs($otherUser)->post(route('lecturer.registers.open', $a['course']), ['date' => now()->toDateString()])->assertForbidden();
        $this->get(route('lecturer.registers.show', $session))->assertForbidden();
        $this->post(route('lecturer.registers.mark', $session), ['statuses' => [$a['student']->id => 'present']])->assertForbidden();
        $this->post(route('lecturer.attendance.correct', $record), ['status' => 'present', 'reason' => 'Trying to edit'])->assertForbidden();
        // Legacy endpoint: same rule.
        $this->post(route('lecturer.attendance.store'), ['course_id' => $a['course']->id, 'date' => now()->toDateString(), 'attendance' => [['student_id' => $a['student']->id, 'status' => 'present']]])->assertForbidden();
        $this->assertSame('absent', $record->fresh()->status);

        // The assigned lecturer edits: reason required, change audited with old and new value.
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.attendance.correct', $record), ['status' => 'present'])->assertSessionHasErrors('reason');
        $this->post(route('lecturer.attendance.correct', $record), ['status' => 'present', 'reason' => 'Medical note seen'])->assertSessionHasNoErrors();
        $this->assertSame('present', $record->fresh()->status);
        $this->assertDatabaseHas('attendance_corrections', ['attendance_id' => $record->id, 'old_status' => 'absent', 'new_status' => 'present', 'reason' => 'Medical note seen', 'changed_by' => $a['lecturer']->user_id]);
        $log = ActivityLog::where('action', 'attendance.corrected')->latest('id')->firstOrFail();
        $this->assertSame('absent', $log->old_values['status']);
        $this->assertSame('present', $log->new_values['status']);

        // An institution admin can also correct, with a reason.
        $this->actingAs($a['admin'])->post(route('universityadmin.attendance.correct', $record), ['status' => 'late', 'reason' => 'Gate log shows 9:20'])->assertSessionHasNoErrors();
        $this->assertSame('late', $record->fresh()->status);
        $this->assertSame(2, \App\Models\AttendanceCorrection::where('attendance_id', $record->id)->count());
    }

    public function test_attendance_is_isolated_between_institutions(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->enrol($a['student'], $a['course']);
        $session = $this->register($a, now()->subDay()->toDateString(), [$a['student']->id => 'present']);
        $record = Attendance::firstOrFail();

        $this->actingAs($b['admin'])->get(route('universityadmin.attendance.session', $session))->assertNotFound();
        $this->post(route('universityadmin.attendance.correct', $record), ['status' => 'absent', 'reason' => 'Cross-tenant attempt'])->assertNotFound();
        $this->get(route('universityadmin.attendance.report', ['course' => $a['course']->id]))->assertNotFound();
        $this->assertDenied($this->actingAs($b['lecturer']->user)->post(route('lecturer.attendance.correct', $record), ['status' => 'absent', 'reason' => 'Cross-tenant attempt']));
        $this->linkParent($b['parent'], $b['student']);
        $this->actingAs($b['parent']->user)->get(route('parent.attendance-reports', ['student_id' => $a['student']->id]))->assertForbidden();
        $this->assertSame('present', $record->fresh()->status);
    }

    public function test_low_attendance_is_flagged_on_the_admin_report_and_notified(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->enrol($a['student'], $a['course']);
        $this->linkParent($a['parent'], $a['student']);
        foreach ([3, 2, 1] as $daysAgo) {
            $this->register($a, now()->subDays($daysAgo)->toDateString(), [$a['student']->id => 'absent']);
        }
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'category' => 'attendance']);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['parent']->user_id, 'category' => 'attendance']);
        $this->actingAs($a['admin'])->get(route('universityadmin.attendance.report', ['course' => $a['course']->id, 'academic_year' => $this->year(), 'semester' => '1']))
            ->assertOk()->assertSee('Below 75%');
    }
}
