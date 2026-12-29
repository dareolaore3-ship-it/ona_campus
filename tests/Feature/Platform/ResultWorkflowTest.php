<?php

namespace Tests\Feature\Platform;

use App\Models\ActivityLog;
use App\Models\Result;
use App\Models\ResultCorrection;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class ResultWorkflowTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function setUpCourse(): array
    {
        $a = $this->makeInstitution('AAA');
        $a['institution']->putSettings(['results_require_approval' => true]);
        $this->fivePointScale($a['institution']); // CA 30 + exam 70
        $this->enrol($a['student'], $a['course']);

        return $a;
    }

    private function period(): array
    {
        return ['academic_year' => $this->year(), 'semester' => '1'];
    }

    public function test_full_workflow_from_entry_to_publication(): void
    {
        $a = $this->setUpCourse();
        $sid = $a['student']->id;
        $lect = $a['lecturer']->user;

        $this->actingAs($lect)->get(route('lecturer.gradebook', [$a['course']] + $this->period()))->assertOk()->assertSee($a['student']->student_id);
        $this->post(route('lecturer.gradebook.save', [$a['course']] + $this->period()), ['scores' => [$sid => ['ca' => 35, 'exam' => 50]]])->assertSessionHasErrors();
        $this->post(route('lecturer.gradebook.save', [$a['course']] + $this->period()), ['scores' => [$sid => ['ca' => 25, 'exam' => 48]]])->assertSessionHas('success');
        $result = Result::firstOrFail();
        $this->assertSame('73.00', (string) $result->total_score);
        $this->assertSame('A', $result->grade);
        $this->assertEquals(5.0, $result->grade_points);
        $this->assertSame('draft', $result->approval_stage);

        $this->post(route('lecturer.gradebook.submit', [$a['course']] + $this->period()))->assertSessionHas('success');
        $this->assertSame('submitted', $result->fresh()->approval_stage);
        // Locked once submitted.
        $this->post(route('lecturer.gradebook.save', [$a['course']] + $this->period()), ['scores' => [$sid => ['ca' => 30, 'exam' => 70]]])->assertSessionHasErrors('scores');
        // Students see nothing yet.
        $this->actingAs($a['student']->user)->get(route('student.transcript'))->assertOk()->assertDontSee('73.00');

        $this->actingAs($a['admin'])->get(route('universityadmin.results.review'))->assertOk()->assertSee($a['course']->code);
        $this->post(route('universityadmin.results.decide', [$a['course']] + $this->period()), ['action' => 'publish'])->assertSessionHas('error'); // must approve first
        $this->post(route('universityadmin.results.decide', [$a['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('success');
        $this->post(route('universityadmin.results.decide', [$a['course']] + $this->period()), ['action' => 'publish'])->assertSessionHas('success');
        $this->assertSame('published', $result->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'category' => 'results', 'title' => 'Results published']);
        $this->assertTrue(ActivityLog::where('action', 'results.published')->exists());
        $this->actingAs($a['student']->user)->get(route('student.transcript'))->assertOk()->assertSee('73.00');
    }

    public function test_reviewer_can_return_results_to_the_lecturer(): void
    {
        $a = $this->setUpCourse();
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.gradebook.save', [$a['course']] + $this->period()), ['scores' => [$a['student']->id => ['ca' => 20, 'exam' => 40]]]);
        $this->post(route('lecturer.gradebook.submit', [$a['course']] + $this->period()));
        $this->actingAs($a['admin'])->post(route('universityadmin.results.decide', [$a['course']] + $this->period()), ['action' => 'reject', 'note' => 'Check exam scripts'])->assertSessionHas('success');
        $this->assertSame('rejected', Result::first()->approval_stage);
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.gradebook.save', [$a['course']] + $this->period()), ['scores' => [$a['student']->id => ['ca' => 21, 'exam' => 40]]])->assertSessionHas('success');
    }

    public function test_students_and_other_institutions_cannot_touch_results(): void
    {
        $a = $this->setUpCourse();
        $b = $this->makeInstitution('BBB');
        $this->actingAs($a['student']->user)->post(route('lecturer.gradebook.save', [$a['course']] + $this->period()), ['scores' => [$a['student']->id => ['ca' => 30, 'exam' => 70]]])->assertForbidden();
        $this->actingAs($b['lecturer']->user)->get(route('lecturer.gradebook', [$a['course']] + $this->period()))->assertNotFound();
        $this->actingAs($b['admin'])->get(route('universityadmin.results.batch', [$a['course']] + $this->period()))->assertNotFound();
        $this->actingAs($b['admin'])->post(route('universityadmin.results.decide', [$a['course']] + $this->period()), ['action' => 'approve'])->assertNotFound();
        $this->assertDatabaseCount('results', 0);
    }

    public function test_corrections_need_a_second_person_and_are_audited(): void
    {
        $a = $this->setUpCourse();
        $result = $this->publishedResult($a['student'], $a['course'], 3, 'C');
        $result->update(['ca_score' => 20, 'exam_score' => 35, 'total_score' => 55, 'lecturer_id' => $a['lecturer']->id]);

        $this->actingAs($a['lecturer']->user)->post(route('lecturer.results.correction', $result), ['ca_score' => 20, 'exam_score' => 45, 'reason' => 'Script page 4 was not added'])->assertSessionHas('success');
        $correction = ResultCorrection::firstOrFail();
        $this->post(route('lecturer.results.correction', $result), ['ca_score' => 20, 'exam_score' => 46, 'reason' => 'Second attempt to stack'])->assertSessionHasErrors('reason');

        $secondAdmin = $this->makeUser(Role::UNIVERSITY_ADMIN, $a['institution']);
        $this->actingAs($a['admin'])->post(route('universityadmin.results.correction', $result), ['ca_score' => 1, 'exam_score' => 1, 'reason' => 'Should be blocked, one pending'])->assertSessionHasErrors('reason');
        $this->actingAs($secondAdmin)->post(route('universityadmin.results.corrections.decide', $correction), ['decision' => 'approve'])->assertSessionHas('success');

        $result->refresh();
        $this->assertSame('65.00', (string) $result->total_score);
        $this->assertSame('B', $result->grade);
        $this->assertEquals(4.0, $result->grade_points);
        $log = ActivityLog::where('action', 'results.corrected')->firstOrFail();
        $this->assertSame('C', $log->old_values['grade']);
        $this->assertSame('B', $log->new_values['grade']);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'title' => 'A result was corrected']);
    }

    public function test_the_requester_cannot_approve_their_own_correction(): void
    {
        $a = $this->setUpCourse();
        $result = $this->publishedResult($a['student'], $a['course'], 3, 'C');
        $this->actingAs($a['admin'])->post(route('universityadmin.results.correction', $result), ['ca_score' => 25, 'exam_score' => 45, 'reason' => 'Transcription error'])->assertSessionHas('success');
        $correction = ResultCorrection::firstOrFail();
        $this->post(route('universityadmin.results.corrections.decide', $correction), ['decision' => 'approve'])->assertSessionHasErrors('decision');
        $this->assertSame('pending', $correction->fresh()->status);
    }

    public function test_retired_quick_entry_routes_no_longer_write_or_publish_results(): void
    {
        $a = $this->setUpCourse();
        $lect = $a['lecturer']->user;
        // Old links land on the gradebook (or the course list).
        $this->actingAs($lect)->get(route('lecturer.results', ['course' => $a['course']->id]))->assertRedirect(route('lecturer.gradebook', $a['course']));
        $this->get(route('lecturer.results'))->assertRedirect(route('lecturer.courses'));
        // Another lecturer's course id does not leak a redirect to it.
        $other = $this->makeInstitution('BBB');
        $this->get(route('lecturer.results', ['course' => $other['course']->id]))->assertRedirect(route('lecturer.courses'));

        $this->post(route('lecturer.results.store'), [
            'student_id' => $a['student']->id, 'course_id' => $a['course']->id, 'semester' => '1', 'academic_year' => $this->year(),
            'assignment_score' => 70, 'midterm_score' => 70, 'final_score' => 70,
        ])->assertStatus(410)->assertSee('gradebook');
        $this->assertSame(0, Result::count());

        // A draft from the gradebook cannot be published through the retired endpoint either.
        $this->post(route('lecturer.gradebook.save', [$a['course']] + $this->period()), ['scores' => [$a['student']->id => ['ca' => 20, 'exam' => 40]]])->assertSessionHas('success');
        $result = Result::firstOrFail();
        $this->post(route('lecturer.results.publish'), ['result_ids' => [$result->id]])->assertStatus(410);
        $this->assertSame(['draft', 'draft'], [$result->fresh()->status, $result->fresh()->approval_stage]);

        // The gradebook path still runs entry -> approval -> publication.
        $this->post(route('lecturer.gradebook.submit', [$a['course']] + $this->period()))->assertSessionHas('success');
        $this->actingAs($a['admin'])->post(route('universityadmin.results.decide', [$a['course']] + $this->period()), ['action' => 'approve'])->assertSessionHas('success');
        $this->post(route('universityadmin.results.decide', [$a['course']] + $this->period()), ['action' => 'publish'])->assertSessionHas('success');
        $this->assertSame('published', $result->fresh()->status);
        $this->assertSame('60.00', (string) $result->fresh()->total_score);
    }

    public function test_lecturer_menu_no_longer_offers_quick_results(): void
    {
        $a = $this->setUpCourse();
        $this->actingAs($a['lecturer']->user)->get(route('lecturer.dashboard'))->assertOk()->assertDontSee(route('lecturer.results'), false);
    }
}
