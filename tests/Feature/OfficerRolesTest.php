<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enquiry;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\Timetable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class OfficerRolesTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    /** Institution A: faculty F1 = {D1, D2}, faculty F2 = {D3}; institution B elsewhere. */
    private function world(array $settings = []): array
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $a['institution']->putSettings($settings);
        $this->fivePointScale($a['institution']);
        $f1 = Faculty::create(['university_id' => $a['institution']->id, 'name' => 'Science']);
        $f2 = Faculty::create(['university_id' => $a['institution']->id, 'name' => 'Arts']);
        $d1 = $a['department'];
        $d1->update(['faculty_id' => $f1->id]);
        $d2 = Department::create(['university_id' => $a['institution']->id, 'faculty_id' => $f1->id, 'name' => 'Dept Two', 'code' => 'D2', 'is_active' => true]);
        $d3 = Department::create(['university_id' => $a['institution']->id, 'faculty_id' => $f2->id, 'name' => 'Dept Three', 'code' => 'D3', 'is_active' => true]);

        $lect2User = $this->makeUser(Role::LECTURER, $a['institution']);
        $lect2 = Lecturer::create(['user_id' => $lect2User->id, 'university_id' => $a['institution']->id, 'department_id' => $d2->id, 'employee_id' => 'EMP-D2']);
        $lect3User = $this->makeUser(Role::LECTURER, $a['institution']);
        $lect3 = Lecturer::create(['user_id' => $lect3User->id, 'university_id' => $a['institution']->id, 'department_id' => $d3->id, 'employee_id' => 'EMP-D3']);
        $course2 = $this->extraCourse($a, 'C-D2', ['department_id' => $d2->id, 'lecturer_id' => $lect2->id]);
        $course3 = $this->extraCourse($a, 'C-D3', ['department_id' => $d3->id, 'lecturer_id' => $lect3->id]);
        $s2User = $this->makeUser(Role::STUDENT, $a['institution']);
        $student2 = Student::create(['user_id' => $s2User->id, 'university_id' => $a['institution']->id, 'department_id' => $d2->id, 'student_id' => 'STU-D2-001', 'year' => '1', 'semester' => '1']);

        return $a + [
            'b' => $b, 'f1' => $f1, 'f2' => $f2, 'd1' => $d1, 'd2' => $d2, 'd3' => $d3, 'course2' => $course2, 'course3' => $course3,
            'lect2' => $lect2, 'lect3' => $lect3, 'student2' => $student2,
            'hod' => $this->makeUser(Role::HOD, $a['institution'], ['department_id' => $d1->id]),
            'officer' => $this->makeUser(Role::DEPARTMENT_OFFICER, $a['institution'], ['department_id' => $d1->id]),
            'facultyOfficer' => $this->makeUser(Role::FACULTY_OFFICER, $a['institution'], ['faculty_id' => $f1->id]),
            'registrar' => $this->makeUser(Role::REGISTRAR, $a['institution']),
        ];
    }

    private function period(): array
    {
        return ['academic_year' => $this->year(), 'semester' => '1'];
    }

    public function test_hod_approves_department_registrations_before_the_registry_and_only_in_scope(): void
    {
        $w = $this->world(['registration_requires_approval' => true, 'registration_requires_hod_approval' => true]);
        $mine = $this->enrol($w['student'], $w['course'], 'pending');
        $otherDept = $this->enrol($w['student2'], $w['course2'], 'pending');
        $foreign = $this->enrol($w['b']['student'], $w['b']['course'], 'pending');

        // Registry cannot jump the HOD step.
        $this->actingAs($w['registrar'])->post(route('registry.registrations.approve', $mine))->assertSessionHas('error');
        $this->assertSame('pending', $mine->fresh()->status);

        $this->actingAs($w['hod'])->get(route('hod.registrations'))->assertOk()->assertSee($w['course']->code)->assertDontSee('C-D2');
        $this->post(route('hod.registrations.approve', $otherDept))->assertForbidden();
        $this->post(route('hod.registrations.approve', $foreign))->assertNotFound();
        $this->post(route('hod.registrations.approve', $mine))->assertSessionHas('success');
        $this->assertNotNull($mine->fresh()->hod_approved_at);
        $this->assertSame('pending', $mine->fresh()->status, 'The HOD does not give the final approval.');

        $this->actingAs($w['registrar'])->post(route('registry.registrations.approve', $mine))->assertSessionHas('success');
        $this->assertSame('enrolled', $mine->fresh()->status);

        // Decline stays in scope too.
        $this->actingAs($w['hod'])->post(route('hod.registrations.reject', $otherDept), ['note' => 'x'])->assertForbidden();
        $this->assertSame('pending', $otherDept->fresh()->status);
        // Other officer roles cannot use HOD routes.
        $this->actingAs($w['officer'])->get(route('hod.registrations'))->assertForbidden();
    }

    public function test_registry_path_is_unchanged_when_the_hod_step_is_off(): void
    {
        $w = $this->world(['registration_requires_approval' => true]);
        $e = $this->enrol($w['student'], $w['course'], 'pending');
        $this->actingAs($w['hod'])->post(route('hod.registrations.approve', $e))->assertSessionHas('error');
        $this->actingAs($w['registrar'])->post(route('registry.registrations.approve', $e))->assertSessionHas('success');
        $this->assertSame('enrolled', $e->fresh()->status);
    }

    public function test_results_chain_runs_hod_then_faculty_then_institution_in_order_and_in_scope(): void
    {
        $w = $this->world(['results_require_approval' => true, 'results_require_hod_review' => true, 'results_require_faculty_review' => true]);
        $this->enrol($w['student'], $w['course']);
        $this->actingAs($w['lecturer']->user)->post(route('lecturer.gradebook.save', [$w['course']] + $this->period()), ['scores' => [$w['student']->id => ['ca' => 25, 'exam' => 50]]])->assertSessionHas('success');
        $this->post(route('lecturer.gradebook.submit', [$w['course']] + $this->period()))->assertSessionHas('success');
        $result = Result::firstOrFail();

        // Out of order: institution and faculty cannot act before the HOD.
        $this->actingAs($w['admin'])->post(route('universityadmin.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('error');
        $this->actingAs($w['facultyOfficer'])->post(route('faculty.officer.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('error');
        $this->assertSame('submitted', $result->fresh()->approval_stage);

        // Scope: HOD of D1 cannot act on D2, faculty officer of F1 cannot act on F2's D3, nobody on institution B.
        $this->actingAs($w['hod'])->post(route('hod.results.decide', [$w['course2']] + $this->period()), ['action' => 'approve'])->assertForbidden();
        $this->post(route('hod.results.decide', [$w['b']['course']] + $this->period()), ['action' => 'approve'])->assertNotFound();
        $this->actingAs($w['facultyOfficer'])->post(route('faculty.officer.results.decide', [$w['course3']] + $this->period()), ['action' => 'approve'])->assertForbidden();

        $this->actingAs($w['hod'])->get(route('hod.results'))->assertOk()->assertSee($w['course']->code);
        $this->post(route('hod.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('success');
        $this->assertSame(['hod_approved', $w['hod']->id], [$result->fresh()->approval_stage, $result->fresh()->hod_approved_by]);
        $this->post(route('hod.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('error');
        $this->actingAs($w['admin'])->post(route('universityadmin.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('error');

        $this->actingAs($w['facultyOfficer'])->get(route('faculty.officer.results'))->assertOk()->assertSee($w['course']->code);
        $this->post(route('faculty.officer.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('success');
        $this->assertSame('faculty_approved', $result->fresh()->approval_stage);

        $this->actingAs($w['admin'])->post(route('universityadmin.results.decide', [$w['course']] + $this->period()), ['action' => 'publish'])->assertSessionHas('error');
        $this->post(route('universityadmin.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('success');
        $this->post(route('universityadmin.results.decide', [$w['course']] + $this->period()), ['action' => 'publish'])->assertSessionHas('success');
        $this->assertSame('published', $result->fresh()->status);
    }

    public function test_officers_can_return_results_at_their_stage_and_the_lecturer_is_told(): void
    {
        $w = $this->world(['results_require_approval' => true, 'results_require_hod_review' => true]);
        $this->enrol($w['student'], $w['course']);
        $this->actingAs($w['lecturer']->user)->post(route('lecturer.gradebook.save', [$w['course']] + $this->period()), ['scores' => [$w['student']->id => ['ca' => 25, 'exam' => 50]]]);
        $this->post(route('lecturer.gradebook.submit', [$w['course']] + $this->period()));
        $this->actingAs($w['hod'])->post(route('hod.results.decide', [$w['course']] + $this->period()), ['action' => 'return'])->assertSessionHasErrors('note');
        $this->post(route('hod.results.decide', [$w['course']] + $this->period()), ['action' => 'return', 'note' => 'Recheck CA'])->assertSessionHas('success');
        $this->assertSame('rejected', Result::first()->approval_stage);
        $this->assertDatabaseHas('notifications', ['user_id' => $w['lecturer']->user_id, 'title' => 'Results returned for review']);
        // Faculty step is off: faculty officer cannot act, institution approves straight after HOD.
        $this->actingAs($w['lecturer']->user)->post(route('lecturer.gradebook.submit', [$w['course']] + $this->period()));
        $this->actingAs($w['hod'])->post(route('hod.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('success');
        $this->actingAs($w['facultyOfficer'])->post(route('faculty.officer.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('error');
        $this->actingAs($w['admin'])->post(route('universityadmin.results.decide', [$w['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('success');
    }

    public function test_hod_allocates_only_department_lecturers_to_department_courses(): void
    {
        $w = $this->world();
        $lect1b = Lecturer::create(['user_id' => $this->makeUser(Role::LECTURER, $w['institution'])->id, 'university_id' => $w['institution']->id, 'department_id' => $w['d1']->id, 'employee_id' => 'EMP-D1-B']);
        $this->actingAs($w['hod'])->get(route('hod.courses'))->assertOk()->assertSee('Allocate');
        $this->put(route('hod.courses.allocate', $w['course']), ['lecturer_id' => $lect1b->id])->assertSessionHas('success');
        $this->assertSame($lect1b->id, $w['course']->fresh()->lecturer_id);
        $this->put(route('hod.courses.allocate', $w['course']), ['lecturer_id' => $w['lect2']->id])->assertSessionHasErrors('lecturer_id');
        $this->put(route('hod.courses.allocate', $w['course']), ['lecturer_id' => $w['b']['lecturer']->id])->assertNotFound();
        $this->put(route('hod.courses.allocate', $w['course2']), ['lecturer_id' => $lect1b->id])->assertForbidden();
        $this->put(route('hod.courses.allocate', $w['b']['course']), ['lecturer_id' => $lect1b->id])->assertNotFound();
        $this->assertSame($w['lect2']->id, $w['course2']->fresh()->lecturer_id);
    }

    public function test_hod_sees_and_acts_on_low_attendance_in_the_department_only(): void
    {
        $w = $this->world();
        $this->actingAs($w['hod'])->get(route('hod.attendance'))->assertOk()->assertSee('Low attendance');
        $this->post(route('hod.attendance.alert', [$w['course']] + $this->period()))->assertSessionHas('success');
        $this->post(route('hod.attendance.alert', [$w['course3']] + $this->period()))->assertForbidden();
        $this->post(route('hod.attendance.alert', [$w['b']['course']] + $this->period()))->assertNotFound();
    }

    public function test_faculty_officer_reports_and_timetable_cover_the_faculty_only(): void
    {
        $w = $this->world();
        Timetable::create(['course_id' => $w['course2']->id, 'department_id' => $w['d2']->id, 'lecturer_id' => $w['lect2']->id, 'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '10:00', 'venue' => 'Hall F1', 'academic_year' => $this->year(), 'year' => '1', 'semester' => '1', 'entry_type' => 'class']);
        Timetable::create(['course_id' => $w['course3']->id, 'department_id' => $w['d3']->id, 'lecturer_id' => $w['lect3']->id, 'day' => 'Monday', 'start_time' => '11:00', 'end_time' => '12:00', 'venue' => 'Hall F2', 'academic_year' => $this->year(), 'year' => '1', 'semester' => '1', 'entry_type' => 'class']);

        $this->actingAs($w['facultyOfficer'])->get(route('faculty.officer.reports', ['academic_year' => $this->year()]))->assertOk()->assertSee('Dept AAA')->assertSee('Dept Two')->assertDontSee('Dept Three');
        $csv = $this->get(route('faculty.officer.reports', ['academic_year' => $this->year(), 'format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Dept Two', $csv);
        $this->assertStringNotContainsString('Dept Three', $csv);
        $this->get(route('faculty.officer.timetable', ['academic_year' => $this->year()]))->assertOk()->assertSee('Hall F1')->assertDontSee('Hall F2')->assertDontSee('Add entry');
        $this->get(route('faculty.officer.students'))->assertOk()->assertSee('STU-D2-001')->assertDontSee($w['b']['student']->student_id);
        // Read-only: the faculty officer cannot write timetable entries.
        $this->post(route('department.officer.timetable.store'), [])->assertForbidden();
    }

    public function test_department_officer_manages_timetable_students_courses_and_enquiries_in_scope(): void
    {
        $w = $this->world();
        $slot = ['entry_type' => 'class', 'day' => 'Tuesday', 'start_time' => '09:00', 'end_time' => '11:00', 'venue' => 'Room 1', 'academic_year' => $this->year()];
        $this->actingAs($w['officer'])->post(route('department.officer.timetable.store'), $slot + ['course_id' => $w['course']->id])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, Timetable::where('course_id', $w['course']->id)->count());
        $this->post(route('department.officer.timetable.store'), $slot + ['course_id' => $w['course2']->id, 'day' => 'Friday'])->assertForbidden();
        $this->post(route('department.officer.timetable.store'), $slot + ['course_id' => $w['b']['course']->id, 'day' => 'Friday'])->assertNotFound();
        // Clashes are still enforced.
        $this->post(route('department.officer.timetable.store'), $slot + ['course_id' => $w['course']->id])->assertSessionHasErrors('timetable');
        $foreignEntry = Timetable::create(['course_id' => $w['course2']->id, 'department_id' => $w['d2']->id, 'lecturer_id' => $w['lect2']->id, 'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '10:00', 'venue' => 'X', 'academic_year' => $this->year(), 'year' => '1', 'semester' => '1', 'entry_type' => 'class']);
        $this->delete(route('department.officer.timetable.destroy', $foreignEntry))->assertForbidden();
        $this->delete(route('department.officer.timetable.destroy', Timetable::where('course_id', $w['course']->id)->first()))->assertSessionHas('success');

        $this->get(route('department.officer.students.show', $w['student']))->assertOk()->assertSee($w['student']->student_id);
        $this->put(route('department.officer.students.update', $w['student']), ['year' => 2, 'phone' => '0800'])->assertSessionHas('success');
        $this->assertSame('2', (string) $w['student']->fresh()->year);
        $this->put(route('department.officer.students.update', $w['student2']), ['year' => 3])->assertForbidden();
        $this->get(route('department.officer.students.show', $w['b']['student']))->assertNotFound();

        $this->post(route('department.officer.courses.store'), ['code' => 'NEW-101', 'name' => 'New Course', 'credits' => 2, 'year' => 1, 'semester' => '1', 'type' => 'core'])->assertSessionHas('success');
        $this->assertDatabaseHas('courses', ['code' => 'NEW-101', 'department_id' => $w['d1']->id, 'university_id' => $w['institution']->id]);
        $this->post(route('department.officer.courses.status', $w['course']))->assertSessionHas('success');
        $this->assertSame('inactive', $w['course']->fresh()->status);
        $this->post(route('department.officer.courses.status', $w['course2']))->assertForbidden();

        $mine = Enquiry::create(['university_id' => $w['institution']->id, 'name' => 'Ada', 'email' => 'ada@example.test', 'subject' => 'Admission AAA', 'message' => 'Hello', 'status' => 'new']);
        $theirs = Enquiry::create(['university_id' => $w['b']['institution']->id, 'name' => 'Bo', 'email' => 'bo@example.test', 'subject' => 'Admission BBB', 'message' => 'Hi', 'status' => 'new']);
        $this->get(route('department.officer.enquiries'))->assertOk()->assertSee('Admission AAA')->assertDontSee('Admission BBB');
        $this->put(route('department.officer.enquiries.update', $mine), ['status' => 'closed'])->assertSessionHas('success');
        $this->assertSame('closed', $mine->fresh()->status);
        $this->put(route('department.officer.enquiries.update', $theirs), ['status' => 'closed'])->assertNotFound();
        // HOD cannot use department-officer write routes.
        $this->actingAs($w['hod'])->post(route('department.officer.courses.store'), ['code' => 'X'])->assertForbidden();
    }
}
