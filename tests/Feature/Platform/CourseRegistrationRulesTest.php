<?php

namespace Tests\Feature\Platform;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\Enrollment;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class CourseRegistrationRulesTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    public function test_prerequisites_must_be_passed_before_registration(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->fivePointScale($a['institution']);
        $advanced = $this->extraCourse($a, 'ADV');
        $this->actingAs($a['admin'])->put(route('universityadmin.courses.requirements', $advanced), ['prerequisites' => [$a['course']->id]])->assertSessionHas('success');

        $this->actingAs($a['student']->user)->post(route('student.courses.enroll'), ['course_id' => $advanced->id])->assertSessionHas('error');
        $this->assertDatabaseMissing('enrollments', ['course_id' => $advanced->id]);

        // A failed attempt is not enough.
        $failed = $this->publishedResult($a['student'], $a['course'], 0, 'F', '2029-2030');
        $this->post(route('student.courses.enroll'), ['course_id' => $advanced->id])->assertSessionHas('error');

        $failed->update(['grade_points' => 4, 'grade' => 'B']);
        $this->post(route('student.courses.enroll'), ['course_id' => $advanced->id])->assertSessionHas('success');
        $this->assertDatabaseHas('enrollments', ['course_id' => $advanced->id, 'student_id' => $a['student']->id, 'status' => 'enrolled']);
    }

    public function test_circular_prerequisites_and_foreign_courses_are_rejected(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $second = $this->extraCourse($a, 'SEC');
        $this->actingAs($a['admin'])->put(route('universityadmin.courses.requirements', $second), ['prerequisites' => [$a['course']->id]])->assertSessionHas('success');
        $this->put(route('universityadmin.courses.requirements', $a['course']), ['prerequisites' => [$second->id]])->assertSessionHasErrors('prerequisites');
        $this->put(route('universityadmin.courses.requirements', $a['course']), ['prerequisites' => [$b['course']->id]])->assertSessionHasErrors('prerequisites.0');
        $this->put(route('universityadmin.courses.requirements', $b['course']), ['prerequisites' => []])->assertNotFound();
    }

    public function test_credit_limit_archived_courses_and_closed_registration_are_enforced(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['institution']->putSettings(['max_credits_per_term' => 5]);
        $big = $this->extraCourse($a, 'BIG', ['credits' => 4]);
        $this->actingAs($a['student']->user)->post(route('student.courses.enroll'), ['course_id' => $a['course']->id])->assertSessionHas('success'); // 3 units
        $this->post(route('student.courses.enroll'), ['course_id' => $big->id])->assertSessionHas('error');                                     // 3 + 4 > 5

        $archived = $this->extraCourse($a, 'OLD', ['credits' => 1]);
        $this->actingAs($a['admin'])->post(route('universityadmin.courses.archive', $archived))->assertSessionHas('success');
        $this->actingAs($a['student']->user)->post(route('student.courses.enroll'), ['course_id' => $archived->id])->assertForbidden();

        $session = AcademicSession::create(['university_id' => $a['institution']->id, 'name' => 'S', 'code' => $this->year(), 'is_current' => true]);
        AcademicTerm::create(['university_id' => $a['institution']->id, 'academic_session_id' => $session->id, 'name' => 'First', 'sequence' => 1, 'is_current' => true, 'registration_open' => false]);
        $small = $this->extraCourse($a, 'SML', ['credits' => 1]);
        $this->post(route('student.courses.enroll'), ['course_id' => $small->id])->assertSessionHas('error');
        $this->assertDatabaseMissing('enrollments', ['course_id' => $small->id]);
    }

    public function test_approval_mode_keeps_registration_pending_until_the_registry_decides(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['institution']->putSettings(['registration_requires_approval' => true]);
        $this->actingAs($a['student']->user)->post(route('student.courses.enroll'), ['course_id' => $a['course']->id])->assertSessionHas('success');
        $enrollment = Enrollment::firstOrFail();
        $this->assertSame('pending', $enrollment->status);
        $this->assertSame(0, $a['student']->fresh()->total_credits);

        $registrar = $this->makeUser(Role::REGISTRAR, $a['institution']);
        $this->actingAs($registrar)->get(route('registry.registrations'))->assertOk()->assertSee($a['student']->student_id);
        $this->post(route('registry.registrations.approve', $enrollment))->assertSessionHas('success');
        $this->assertSame('enrolled', $enrollment->fresh()->status);
        $this->assertSame(3, $a['student']->fresh()->total_credits);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'category' => 'registration', 'title' => 'Course registration approved']);
    }

    public function test_registry_of_another_institution_cannot_decide_a_registration(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $enrollment = $this->enrol($a['student'], $a['course'], 'pending');
        $this->actingAs($b['admin'])->post(route('registry.registrations.approve', $enrollment))->assertNotFound();
        $this->actingAs($b['admin'])->post(route('registry.registrations.reject', $enrollment), ['note' => 'x'])->assertNotFound();
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->actingAs($a['student']->user)->get(route('registry.registrations'))->assertForbidden();
    }

    public function test_a_course_with_a_recorded_result_cannot_be_dropped(): void
    {
        $a = $this->makeInstitution('AAA');
        $enrollment = $this->enrol($a['student'], $a['course']);
        $this->publishedResult($a['student'], $a['course'], 4);
        $this->actingAs($a['student']->user)->post(route('student.enrollments.drop', $enrollment))->assertSessionHas('error');
        $this->assertSame('enrolled', $enrollment->fresh()->status);
    }
}
