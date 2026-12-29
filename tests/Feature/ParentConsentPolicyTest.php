<?php

namespace Tests\Feature;

use App\Models\ParentChildLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class ParentConsentPolicyTest extends TestCase
{
    use BuildsInstitutions, RefreshDatabase;

    private function approvedLink(array $set): ParentChildLink
    {
        return ParentChildLink::create(['parent_id' => $set['parent']->id, 'student_id' => $set['student']->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);
    }

    public function test_student_can_withdraw_consent_and_parent_loses_access_immediately(): void
    {
        $a = $this->makeInstitution('AAA');
        $link = $this->approvedLink($a);
        $parentUser = $a['parent']->user;

        $this->actingAs($parentUser)->get(route('parent.children.performance', $a['student']))->assertOk();

        $this->actingAs($a['student']->user)->post(route('student.parent-requests.revoke', $link))->assertRedirect()->assertSessionHas('success');
        $link->refresh();
        $this->assertSame('rejected', $link->status);
        $this->assertNotNull($link->revoked_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'parent_access_revoked', 'entity_id' => $link->id]);

        $this->actingAs($parentUser)->get(route('parent.children.performance', $a['student']))->assertForbidden();
        $this->assertSame(0, $a['parent']->fresh()->students()->count());
    }

    public function test_parent_cannot_immediately_re_request_after_withdrawal(): void
    {
        $a = $this->makeInstitution('AAA');
        $link = $this->approvedLink($a);
        $this->actingAs($a['student']->user)->post(route('student.parent-requests.revoke', $link));

        $this->actingAs($a['parent']->user)->post(route('parent.connect-child.store'), ['student_id' => $a['student']->student_id])
            ->assertSessionHasErrors('student_id');
        $this->assertSame('rejected', $link->fresh()->status);
    }

    public function test_only_the_student_can_withdraw_their_own_link(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $link = $this->approvedLink($a);

        $this->actingAs($b['student']->user)->post(route('student.parent-requests.revoke', $link))->assertForbidden();
        $this->assertSame('approved', $link->fresh()->status);
    }

    public function test_institution_policy_can_switch_parent_access_off(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->approvedLink($a);
        $parentUser = $a['parent']->user;

        $a['institution']->update(['parent_access_policy' => 'disabled']);

        $this->actingAs($parentUser->fresh())->get(route('parent.children.performance', $a['student']))->assertForbidden();
        $this->assertSame(0, $a['parent']->fresh()->students()->count());
        $this->actingAs($parentUser->fresh())->post(route('parent.connect-child.store'), ['student_id' => $a['student']->student_id])
            ->assertSessionHasErrors('student_id');
    }

    public function test_parent_cannot_probe_student_ids_at_other_institutions(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');

        $foreign = $this->actingAs($a['parent']->user)->post(route('parent.connect-child.store'), ['student_id' => $b['student']->student_id]);
        $missing = $this->actingAs($a['parent']->user)->post(route('parent.connect-child.store'), ['student_id' => 'DOES-NOT-EXIST']);

        $foreign->assertSessionHasErrors('student_id');
        $missing->assertSessionHasErrors('student_id');
        $this->assertSame(session('errors')->first('student_id'), 'No student at your institution matches that ID.');
        $this->assertDatabaseCount('parent_child_links', 0);
    }

    public function test_admin_can_set_the_policy_and_change_is_audited(): void
    {
        $a = $this->makeInstitution('AAA');

        $this->actingAs($a['admin'])->put(route('universityadmin.institution.update'), [
            'name' => 'Renamed Institution', 'type' => 'polytechnic', 'parent_access_policy' => 'disabled', 'public_profile_enabled' => '1',
        ])->assertRedirect(route('universityadmin.institution.edit'));

        $institution = $a['institution']->fresh();
        $this->assertSame('disabled', $institution->parent_access_policy);
        $this->assertSame('polytechnic', $institution->type);
        $this->assertTrue($institution->public_profile_enabled);
        $this->assertDatabaseHas('activity_logs', ['action' => 'institution_settings_updated', 'user_id' => $a['admin']->id]);
    }

    public function test_institution_settings_validate_input(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->put(route('universityadmin.institution.update'), [
            'name' => '', 'type' => 'spaceship', 'parent_access_policy' => 'everyone', 'brand_color' => 'red', 'website' => 'not a url',
        ])->assertSessionHasErrors(['name', 'type', 'parent_access_policy', 'brand_color', 'website']);
    }
}
