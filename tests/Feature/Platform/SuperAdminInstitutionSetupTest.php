<?php

namespace Tests\Feature\Platform;

use App\Models\ActivityLog;
use App\Models\GradingScale;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class SuperAdminInstitutionSetupTest extends TestCase
{
    use RefreshDatabase, BuildsInstitutions, BuildsAcademicRecords;

    public function test_super_admin_picks_a_grading_preset_for_an_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $super = $this->makeUser(Role::SUPER_ADMIN, null);

        $this->actingAs($super)->get(route('superadmin.universities.setup', $a['institution']))->assertOk()
            ->assertSee('No grading scale yet')->assertSee('5.0 scale');
        $this->post(route('superadmin.universities.grading.store', $a['institution']), ['preset' => 'five_point'])->assertSessionHas('success');
        $this->post(route('superadmin.universities.grading.store', $a['institution']), ['preset' => 'nope'])->assertSessionHasErrors('preset');

        $scale = GradingScale::withoutGlobalScopes()->where('university_id', $a['institution']->id)->sole();
        $this->assertTrue((bool) $scale->is_default);
        $this->assertSame(0, GradingScale::withoutGlobalScopes()->where('university_id', $b['institution']->id)->count());
        $this->assertTrue(ActivityLog::where('action', 'grading.scale_created')->exists());

        $this->post(route('superadmin.universities.grading.store', $a['institution']), ['preset' => 'four_point'])->assertSessionHas('success');
        $this->assertFalse((bool) $scale->fresh()->is_default);
        $this->post(route('superadmin.universities.grading.default', [$a['institution'], $scale->id]))->assertSessionHas('success');
        $this->assertTrue((bool) $scale->fresh()->is_default);
        $this->assertSame(1, GradingScale::withoutGlobalScopes()->where('university_id', $a['institution']->id)->where('is_default', true)->count());

        // A scale from another institution cannot be targeted through this institution's URL.
        $foreign = GradingScale::createFromPreset($b['institution']->id, 'five_point');
        $this->post(route('superadmin.universities.grading.default', [$a['institution'], $foreign->id]))->assertNotFound();
    }

    public function test_super_admin_edits_institution_rules_with_the_same_validation(): void
    {
        $a = $this->makeInstitution('AAA');
        $super = $this->makeUser(Role::SUPER_ADMIN, null);
        $valid = ['min_credits_per_term' => 12, 'max_credits_per_term' => 24, 'attendance_threshold' => 70, 'currency' => 'NGN', 'results_require_approval' => '1'];

        $this->actingAs($super)->put(route('superadmin.universities.settings.update', $a['institution']), $valid)->assertSessionHas('success');
        $fresh = $a['institution']->fresh();
        $this->assertTrue($fresh->setting('results_require_approval'));
        $this->assertFalse($fresh->setting('admissions_open'));
        $this->assertSame(24, (int) $fresh->setting('max_credits_per_term'));

        $this->put(route('superadmin.universities.settings.update', $a['institution']), ['max_credits_per_term' => 5] + $valid + ['min_credits_per_term' => 10])
            ->assertSessionHasErrors('max_credits_per_term');
    }

    public function test_only_super_admins_reach_institution_setup(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->get(route('superadmin.universities.setup', $a['institution']))->assertForbidden();
        $this->actingAs($a['admin'])->post(route('superadmin.universities.grading.store', $a['institution']), ['preset' => 'five_point'])->assertForbidden();
    }

    public function test_institution_pages_render_for_super_admin(): void
    {
        $a = $this->makeInstitution('AAA');
        $super = $this->makeUser(Role::SUPER_ADMIN, null);
        $this->actingAs($super)->get(route('superadmin.universities'))->assertOk()->assertSee('Institution AAA')->assertSee(route('superadmin.universities.setup', $a['institution']), false);
        $this->get(route('superadmin.universities.create'))->assertOk()->assertSee('for="code"', false);
        $this->get(route('superadmin.universities.edit', $a['institution']))->assertOk()->assertSee('Delete permanently');
        $this->get(route('superadmin.universities', ['search' => 'zzz']))->assertOk()->assertSee('No institutions match these filters');
    }
}
