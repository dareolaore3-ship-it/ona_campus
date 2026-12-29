<?php

namespace Tests\Feature\Acceptance;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\GradingScale;
use App\Models\Programme;
use App\Models\Result;
use App\Models\ResultCorrection;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AssertsDenied;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** (c) course -> programme -> registration rules -> approval; (d) gradebook -> scale -> review -> publication -> correction. */
class RegistrationAndResultsAcceptanceTest extends TestCase
{
    use AssertsDenied, BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function courseForm(array $a, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Data Structures', 'code' => 'CSC201', 'department_id' => $a['department']->id, 'lecturer_id' => $a['lecturer']->id,
            'academic_year' => $this->year(), 'credits' => 3, 'year' => '1', 'semester' => '1', 'type' => 'core', 'hours_per_week' => 3,
        ], $overrides);
    }

    public function test_admin_creates_course_in_a_programme_and_student_registers_under_the_rules_then_admin_approves(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['institution']->putSettings(['registration_requires_approval' => true, 'max_credits_per_term' => 7]);
        $this->fivePointScale($a['institution']);
        $gst = Department::create(['university_id' => $a['institution']->id, 'name' => 'General Studies', 'code' => 'GST', 'is_active' => true]);
        $programme = Programme::create(['university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'name' => 'B.Sc. Computer Science', 'code' => 'BSC-CSC', 'is_active' => true]);
        $a['student']->update(['programme_id' => $programme->id]);

        // Admin creates two courses; one is a programme course owned by another department.
        $this->actingAs($a['admin'])->post(route('universityadmin.courses.store'), $this->courseForm($a))->assertSessionHasNoErrors();
        $this->post(route('universityadmin.courses.store'), $this->courseForm($a, ['code' => 'GST101', 'name' => 'Use of English', 'department_id' => $gst->id, 'programme_id' => $programme->id, 'credits' => 2]))->assertSessionHasNoErrors();
        $this->post(route('universityadmin.courses.store'), $this->courseForm($a, ['code' => 'CSC202', 'name' => 'Algorithms', 'credits' => 3]))->assertSessionHasNoErrors();
        $csc201 = Course::where('code', 'CSC201')->firstOrFail();
        $gst101 = Course::where('code', 'GST101')->firstOrFail();
        $csc202 = Course::where('code', 'CSC202')->firstOrFail();
        $this->assertSame($programme->id, (int) $gst101->programme_id);
        // CSC202 requires CSC201.
        $this->put(route('universityadmin.courses.requirements', $csc202), ['prerequisites' => [$csc201->id], 'programme_id' => $programme->id])->assertSessionHasNoErrors();

        // Student sees programme and department courses.
        $this->actingAs($a['student']->user)->get(route('student.courses'))->assertOk()->assertSee('CSC201')->assertSee('GST101')->assertSee('CSC202');

        // Prerequisite blocks CSC202.
        $this->post(route('student.courses.enroll'), ['course_id' => $csc202->id])->assertSessionHas('error');
        $this->assertDatabaseMissing('enrollments', ['course_id' => $csc202->id]);

        // CSC201 (3) + GST101 (2) + seeded course (3) = 8 > 7: third registration refused.
        $this->post(route('student.courses.enroll'), ['course_id' => $csc201->id])->assertSessionHas('success');
        $this->post(route('student.courses.enroll'), ['course_id' => $gst101->id])->assertSessionHas('success');
        $this->post(route('student.courses.enroll'), ['course_id' => $a['course']->id])->assertSessionHas('error');
        $this->assertSame(2, Enrollment::where('student_id', $a['student']->id)->where('status', 'pending')->count());
        $this->get(route('student.courses'))->assertOk()->assertSee('Awaiting approval');

        // Registry approves.
        $this->actingAs($a['admin'])->get(route('registry.registrations'))->assertOk()->assertSee('CSC201');
        foreach (Enrollment::where('status', 'pending')->get() as $enrollment) {
            $this->post(route('registry.registrations.approve', $enrollment))->assertSessionHas('success');
        }
        $this->assertSame(2, Enrollment::where('student_id', $a['student']->id)->where('status', 'enrolled')->count());
        $this->assertSame(5, $a['student']->fresh()->total_credits);
        $this->actingAs($a['student']->user)->get(route('student.courses'))->assertOk()->assertSee('Registered courses')->assertSee('Use of English');
    }

    public function test_a_failed_course_can_be_carried_over_from_a_lower_level(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->fivePointScale($a['institution']);
        $a['student']->update(['year' => '2']);
        $this->publishedResult($a['student'], $a['course'], 0, 'F', '2020-2021');
        $this->actingAs($a['student']->user)->get(route('student.courses'))->assertOk()->assertSee($a['course']->code)->assertSee('Carry-over');
        $this->post(route('student.courses.enroll'), ['course_id' => $a['course']->id])->assertSessionHas('success');
        // A level-1 course the student never failed is not open to a level-2 student.
        $other = $this->extraCourse($a, 'L1-ONLY');
        $this->post(route('student.courses.enroll'), ['course_id' => $other->id])->assertForbidden();
    }

    public function test_registration_is_isolated_between_institutions(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->assertDenied($this->actingAs($b['student']->user)->post(route('student.courses.enroll'), ['course_id' => $a['course']->id]));
        $this->assertDatabaseCount('enrollments', 0);
        $this->actingAs($b['admin'])->post(route('universityadmin.courses.store'), $this->courseForm($a, ['department_id' => $a['department']->id]))->assertStatus(422);
        $programme = Programme::create(['university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'name' => 'P', 'code' => 'P1', 'is_active' => true]);
        $this->post(route('universityadmin.courses.store'), $this->courseForm($b, ['programme_id' => $programme->id]))->assertSessionHasErrors('programme_id');
    }

    /** @return array<string, mixed> */
    private function gradebookCase(string $preset): array
    {
        $a = $this->makeInstitution('AAA');
        $a['institution']->putSettings(['results_require_approval' => true]);
        $scale = GradingScale::createFromPreset($a['institution']->id, $preset);
        $this->enrol($a['student'], $a['course']);

        return $a + ['scale' => $scale, 'period' => ['academic_year' => $this->year(), 'semester' => '1']];
    }

    private function enterAndPublish(array $a, float $ca, float $exam): Result
    {
        $p = $a['period'];
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.gradebook.save', [$a['course']] + $p), ['scores' => [$a['student']->id => ['ca' => $ca, 'exam' => $exam]]])->assertSessionHas('success');
        $result = Result::where('student_id', $a['student']->id)->firstOrFail();
        // Nothing is visible before publication.
        $this->actingAs($a['student']->user)->get(route('student.results'))->assertOk()->assertDontSee($a['course']->code . ' ');
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.gradebook.submit', [$a['course']] + $p))->assertSessionHas('success');
        $this->actingAs($a['admin'])->post(route('universityadmin.results.decide', [$a['course']] + $p), ['action' => 'approve'])->assertSessionHas('success');
        $this->assertNull($result->fresh()->published_at);
        $this->actingAs($a['student']->user)->get(route('student.transcript'))->assertOk()->assertDontSee($a['course']->name);
        $this->actingAs($a['admin'])->post(route('universityadmin.results.decide', [$a['course']] + $p), ['action' => 'publish'])->assertSessionHas('success');

        return $result->fresh();
    }

    public function test_grade_follows_a_five_point_scale_and_appears_only_after_publication(): void
    {
        $a = $this->gradebookCase('five_point');
        $result = $this->enterAndPublish($a, 22, 41); // 63 -> B on the Nigerian 5.0 scale
        $this->assertSame('63.00', (string) $result->total_score);
        $this->assertSame('B', $result->grade);
        $this->assertEquals(4.0, (float) $result->grade_points);
        $this->assertSame('published', $result->status);
        $this->actingAs($a['student']->user)->get(route('student.transcript'))->assertOk()->assertSee($a['course']->name)->assertSee('63.00');
        $this->actingAs($a['student']->user)->get(route('student.results'))->assertOk()->assertSee($a['course']->code);
        $this->linkParent($a['parent'], $a['student']);
        $this->actingAs($a['parent']->user)->get(route('parent.children.performance', $a['student']))->assertOk()->assertSee($a['course']->name);
    }

    public function test_grade_follows_a_four_point_scale(): void
    {
        $a = $this->gradebookCase('four_point');
        $result = $this->enterAndPublish($a, 25, 50); // 75
        $band = $a['scale']->bands()->where('min_score', '<=', 75)->where('max_score', '>=', 75)->firstOrFail();
        $this->assertSame($band->grade, $result->grade);
        $this->assertEquals((float) $band->points, (float) $result->grade_points);
        $this->assertLessThanOrEqual(4.0, (float) $result->grade_points);
    }

    public function test_a_published_result_correction_is_audited_and_needs_another_approver(): void
    {
        $a = $this->gradebookCase('five_point');
        $result = $this->enterAndPublish($a, 20, 30); // 50 -> C
        $this->assertSame('C', $result->grade);
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.results.correction', $result), ['ca_score' => 20, 'exam_score' => 50, 'reason' => 'Exam script page 3 not added up'])->assertSessionHas('success');
        $correction = ResultCorrection::firstOrFail();
        $this->assertSame('C', $result->fresh()->grade, 'Unchanged until approved.');
        $this->actingAs($a['admin'])->post(route('universityadmin.results.corrections.decide', $correction), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('A', $result->fresh()->grade);
        $log = ActivityLog::where('action', 'results.corrected')->firstOrFail();
        $this->assertSame('C', $log->old_values['grade']);
        $this->assertSame('A', $log->new_values['grade']);
    }

    public function test_results_are_isolated_between_institutions(): void
    {
        $a = $this->gradebookCase('five_point');
        $b = $this->makeInstitution('BBB');
        $result = $this->enterAndPublish($a, 20, 40);
        $this->assertDenied($this->actingAs($b['lecturer']->user)->post(route('lecturer.results.correction', $result), ['ca_score' => 1, 'exam_score' => 1, 'reason' => 'Cross tenant attempt here']));
        $this->assertDenied($this->actingAs($b['admin'])->post(route('universityadmin.results.correction', $result), ['ca_score' => 1, 'exam_score' => 1, 'reason' => 'Cross tenant attempt here']));
        $this->assertDenied($this->actingAs($b['admin'])->get(route('registry.students.show', $a['student'])));
        $this->linkParent($b['parent'], $b['student']);
        $this->assertDenied($this->actingAs($b['parent']->user)->get(route('parent.children.performance', $a['student'])));
        $this->assertSame(0, ResultCorrection::count());
    }
}
