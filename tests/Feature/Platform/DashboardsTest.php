<?php

namespace Tests\Feature\Platform;

use App\Models\AdmissionApplication;
use App\Models\Enrollment;
use App\Models\Result;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** Role dashboards show real records only, with honest empty states and working links. */
class DashboardsTest extends TestCase
{
    use RefreshDatabase, BuildsInstitutions, BuildsAcademicRecords;

    public function test_lecturer_dashboard_flags_returned_results_and_links_the_gradebook(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->enrol($a['student'], $a['course']);
        Result::create(['student_id' => $a['student']->id, 'course_id' => $a['course']->id, 'lecturer_id' => $a['lecturer']->id,
            'semester' => '1', 'academic_year' => $this->year(), 'total_score' => 55, 'grade' => 'C', 'grade_points' => 2,
            'credit_hours' => 3, 'status' => 'draft', 'approval_stage' => 'rejected']);

        $this->actingAs($a['lecturer']->user)->get(route('lecturer.dashboard'))->assertOk()
            ->assertSee('1 result returned for changes')
            ->assertSee(route('lecturer.gradebook', $a['course']), false)
            ->assertSee('Course AAA')
            ->assertDontSee('Pass rate</p>' . "\n" . '0.0%', false);
    }

    public function test_lecturer_dashboard_empty_state_without_courses(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['course']->update(['lecturer_id' => null]);
        $this->actingAs($a['lecturer']->user)->get(route('lecturer.dashboard'))->assertOk()
            ->assertSee('No courses assigned to you yet')
            ->assertSee('Appears once results are published');
    }

    public function test_institution_admin_sees_real_queues_and_setup_prompts(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->enrol($a['student'], $a['course'], 'pending');
        $this->enrol($b['student'], $b['course'], 'pending');
        AdmissionApplication::withoutGlobalScopes()->create(['university_id' => $a['institution']->id, 'reference' => 'APP-1', 'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'ada@example.test', 'status' => 'submitted', 'consent_at' => now()]);

        $this->actingAs($a['admin'])->get(route('universityadmin.dashboard'))->assertOk()
            ->assertSee('Admission applications to decide')
            ->assertSee('Course registrations awaiting approval')
            ->assertDontSee('Fee payments to verify')
            ->assertSee('Choose a grading scale')
            ->assertSee('Create a session and set the current term');

        $this->fivePointScale($a['institution']);
        $this->get(route('universityadmin.dashboard'))->assertOk()->assertDontSee('Choose a grading scale');
    }

    public function test_institution_admin_with_nothing_pending_gets_an_empty_state(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->get(route('universityadmin.dashboard'))->assertOk()->assertSee('Nothing waiting on you');
    }

    public function test_parent_dashboard_uses_published_results_and_only_approved_children(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->linkParent($a['parent'], $a['student']);
        $this->publishedResult($a['student'], $a['course'], 4.0, 'A');
        $other = $this->makeInstitution('BBB');

        $this->actingAs($a['parent']->user)->get(route('parent.dashboard'))->assertOk()
            ->assertSee($a['student']->user->name)
            ->assertSee('4.00')
            ->assertSee('No classes marked yet');
        $this->get(route('parent.dashboard', ['child' => $other['student']->id]))->assertOk()
            ->assertSee($a['student']->user->name)
            ->assertDontSee($other['student']->user->name);
    }

    public function test_parent_without_children_sees_how_to_connect(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['parent']->user)->get(route('parent.dashboard'))->assertOk()
            ->assertSee('No connected students yet')
            ->assertSee(route('parent.connect-child'), false);
    }

    public function test_officer_dashboard_flags_courses_without_a_lecturer(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['course']->update(['lecturer_id' => null]);
        $hod = $this->makeUser(Role::HOD, $a['institution'], ['department_id' => $a['department']->id]);

        $this->actingAs($hod)->get(route('hod.dashboard'))->assertOk()
            ->assertSee('1 active course without a lecturer')
            ->assertSee('Department of ' . $a['department']->name);
    }

    public function test_super_admin_dashboard_lists_institutions_and_health(): void
    {
        $a = $this->makeInstitution('AAA');
        $super = $this->makeUser(Role::SUPER_ADMIN, null);
        $this->actingAs($super)->get(route('superadmin.dashboard'))->assertOk()
            ->assertSee('Institution AAA')
            ->assertSee('System health')
            ->assertSee(route('superadmin.universities.edit', $a['institution']), false);
    }
}
