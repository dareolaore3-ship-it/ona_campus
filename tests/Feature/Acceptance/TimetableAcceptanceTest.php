<?php

namespace Tests\Feature\Acceptance;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\Role;
use App\Models\Student;
use App\Models\Timetable;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** (a) Admin builds the timetable; students and lecturers see it; clashes are refused. */
class TimetableAcceptanceTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function slot(array $overrides = []): array
    {
        return array_merge(['entry_type' => 'class', 'day' => 'Tuesday', 'start_time' => '09:00', 'end_time' => '11:00', 'academic_year' => $this->year()], $overrides);
    }

    public function test_admin_entry_is_persisted_and_shown_to_the_student_and_the_lecturer(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->enrol($a['student'], $a['course']);
        $venue = Venue::create(['university_id' => $a['institution']->id, 'name' => 'Main Lecture Theatre', 'capacity' => 300]);

        $this->actingAs($a['admin'])->post(route('universityadmin.timetable.store'), $this->slot([
            'course_id' => $a['course']->id, 'lecturer_id' => $a['lecturer']->id, 'venue_id' => $venue->id,
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $entry = Timetable::firstOrFail();
        $this->assertSame('Main Lecture Theatre', $entry->venue);
        $this->assertSame((int) $a['lecturer']->id, (int) $entry->lecturer_id);
        $this->assertSame('Tuesday', $entry->day);
        $this->assertDatabaseHas('activity_logs', ['action' => 'timetable.created']);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'category' => 'timetable']);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['lecturer']->user_id, 'category' => 'timetable']);

        $this->actingAs($a['student']->user)->get(route('student.timetable'))->assertOk()
            ->assertSee($a['course']->code)->assertSee('Main Lecture Theatre')->assertSee('09:00');
        $this->actingAs($a['lecturer']->user)->get(route('lecturer.timetable'))->assertOk()
            ->assertSee($a['course']->code)->assertSee('Main Lecture Theatre');
        $this->actingAs($a['admin'])->get(route('universityadmin.timetable'))->assertOk()->assertSee($a['course']->code);
    }

    public function test_saturday_classes_exams_and_carryover_courses_reach_the_student(): void
    {
        $a = $this->makeInstitution('AAA');
        $other = \App\Models\Department::create(['university_id' => $a['institution']->id, 'name' => 'General Studies', 'code' => 'GST', 'is_active' => true]);
        $elective = $this->extraCourse($a, 'GST101', ['department_id' => $other->id]);
        $this->enrol($a['student'], $a['course']);
        $this->enrol($a['student'], $elective);

        $this->actingAs($a['admin']);
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $a['course']->id, 'day' => 'Saturday', 'venue' => 'Hall S']))->assertSessionHasNoErrors();
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $elective->id, 'day' => 'Wednesday', 'venue' => 'Hall G']))->assertSessionHasNoErrors();
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $a['course']->id, 'entry_type' => 'exam', 'exam_date' => now()->addMonth()->toDateString(), 'venue' => 'Exam Hall']))->assertSessionHasNoErrors();

        $this->actingAs($a['student']->user)->get(route('student.timetable'))->assertOk()
            ->assertSee('Saturday')->assertSee('Hall S')->assertSee('GST101')->assertSee('Exam Hall');
        $this->actingAs($a['lecturer']->user)->get(route('lecturer.timetable'))->assertOk()->assertSee('Exam Hall');
    }

    public function test_lecturer_view_follows_the_institution_session_not_the_calendar_year(): void
    {
        $a = $this->makeInstitution('AAA');
        $session = AcademicSession::create(['university_id' => $a['institution']->id, 'name' => '2031/2032', 'code' => '2031-2032', 'is_current' => true]);
        AcademicTerm::create(['university_id' => $a['institution']->id, 'academic_session_id' => $session->id, 'name' => 'First semester', 'sequence' => 1, 'is_current' => true, 'registration_open' => true]);
        $this->enrol($a['student'], $a['course'], 'enrolled', '2031-2032');

        $this->actingAs($a['admin'])->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $a['course']->id, 'venue' => 'Room 31', 'academic_year' => '2031-2032']))->assertSessionHasNoErrors();

        $this->actingAs($a['lecturer']->user)->get(route('lecturer.timetable'))->assertOk()->assertSee('Room 31');
        $this->actingAs($a['student']->user)->get(route('student.timetable'))->assertOk()->assertSee('Room 31');
    }

    public function test_lecturer_venue_and_student_group_clashes_are_rejected_with_validation_errors(): void
    {
        $a = $this->makeInstitution('AAA');
        $second = $this->extraCourse($a, 'C-AAA-2');
        $otherLecturerUser = $this->makeUser(Role::LECTURER, $a['institution']);
        $otherLecturer = \App\Models\Lecturer::create(['user_id' => $otherLecturerUser->id, 'university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'employee_id' => 'EMP-AAA-2']);
        $level2 = $this->extraCourse($a, 'C-AAA-L2', ['year' => '2', 'lecturer_id' => $otherLecturer->id]);
        $level3 = $this->extraCourse($a, 'C-AAA-L3', ['year' => '3', 'lecturer_id' => $otherLecturer->id]);

        $this->actingAs($a['admin'])->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $a['course']->id, 'venue' => 'Room A']))->assertSessionHasNoErrors();

        // Same lecturer, overlapping time, different room and level.
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $level2->id, 'lecturer_id' => $a['lecturer']->id, 'venue' => 'Room B', 'start_time' => '10:00', 'end_time' => '12:00']))
            ->assertSessionHasErrors('timetable');
        // Same room, different lecturer and level.
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $level3->id, 'venue' => 'room a ']))
            ->assertSessionHasErrors('timetable');
        // Same student group (department, level 1, semester 1), different lecturer and room.
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $second->id, 'lecturer_id' => $otherLecturer->id, 'venue' => 'Room C', 'start_time' => '10:30', 'end_time' => '11:30']))
            ->assertSessionHasErrors('timetable');
        // End before start.
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $second->id, 'venue' => 'Room C', 'start_time' => '12:00', 'end_time' => '11:00']))
            ->assertSessionHasErrors('end_time');
        $this->assertSame(1, Timetable::count());

        // Back-to-back is not a clash.
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $second->id, 'venue' => 'Room A', 'start_time' => '11:00', 'end_time' => '12:00']))->assertSessionHasNoErrors();
        $this->assertSame(2, Timetable::count());

        // Editing an entry into a clash is refused too.
        $entry = Timetable::where('course_id', $second->id)->firstOrFail();
        $this->put(route('universityadmin.timetable.update', $entry), $this->slot(['course_id' => $second->id, 'venue' => 'Room A', 'start_time' => '10:00', 'end_time' => '11:30']))->assertSessionHasErrors('timetable');
        $this->assertSame('11:00', substr($entry->fresh()->start_time, 0, 5));
    }

    public function test_timetable_is_isolated_between_institutions(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->actingAs($a['admin'])->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $a['course']->id, 'venue' => 'Room A']));
        $entry = Timetable::firstOrFail();

        // Another institution's admin cannot read, edit, delete, or schedule a foreign course.
        $this->actingAs($b['admin'])->get(route('universityadmin.timetable'))->assertOk()->assertDontSee($a['course']->code);
        $this->get(route('universityadmin.timetable.edit', $entry))->assertNotFound();
        $this->put(route('universityadmin.timetable.update', $entry), $this->slot(['course_id' => $a['course']->id, 'venue' => 'X']))->assertNotFound();
        $this->delete(route('universityadmin.timetable.destroy', $entry))->assertNotFound();
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $a['course']->id, 'venue' => 'X']))->assertNotFound();
        // Same room name at another institution is no clash.
        $this->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $b['course']->id, 'venue' => 'Room A']))->assertSessionHasNoErrors();
        $this->assertSame(2, Timetable::withoutGlobalScopes()->count());

        // Students and lecturers of B do not see A's slot.
        $this->enrol($b['student'], $b['course']);
        $this->actingAs($b['student']->user)->get(route('student.timetable'))->assertOk()->assertDontSee($a['course']->code);
        // Students cannot write the timetable.
        $this->actingAs($a['student']->user)->post(route('universityadmin.timetable.store'), $this->slot(['course_id' => $a['course']->id, 'venue' => 'Y']))->assertForbidden();
    }
}
