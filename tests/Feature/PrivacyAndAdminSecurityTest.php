<?php

namespace Tests\Feature;

use App\Models\ParentChildLink;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class PrivacyAndAdminSecurityTest extends TestCase
{
    use BuildsInstitutions, RefreshDatabase;

    public function test_user_can_download_their_data_without_secrets(): void
    {
        $a = $this->makeInstitution('AAA');
        ParentChildLink::create(['parent_id' => $a['parent']->id, 'student_id' => $a['student']->id, 'status' => 'approved', 'approved_at' => now(), 'verified_at' => now(), 'requested_at' => now()]);
        $user = $a['student']->user;

        $response = $this->actingAs($user)->get(route('profile.export'))->assertOk();
        $response->assertHeader('Content-Disposition');
        $data = $response->json();

        $this->assertSame($user->email, $data['account']['email']);
        $this->assertSame($a['student']->student_id, $data['student_record']['student_id']);
        $this->assertCount(1, $data['student_record']['parent_links']);
        $raw = $response->getContent();
        $this->assertStringNotContainsString($user->password, $raw);
        $this->assertStringNotContainsString('remember_token', $raw);
        $this->assertDatabaseHas('activity_logs', ['action' => 'personal_data_exported', 'user_id' => $user->id]);
    }

    public function test_data_export_requires_sign_in(): void
    {
        $this->get(route('profile.export'))->assertRedirect(route('login'));
    }

    public function test_super_admin_settings_accept_only_known_keys(): void
    {
        $super = $this->makeUser(Role::SUPER_ADMIN, null);
        $this->actingAs($super)->post(route('superadmin.settings.update'), ['app_name' => 'Ona', 'support_email' => 'help@example.test', 'evil_key' => 'x', 'is_admin' => '1'])->assertRedirect();

        $this->assertSame('Ona', Setting::where('key', 'app_name')->value('value'));
        $this->assertNull(Setting::where('key', 'evil_key')->first());
        $this->assertNull(Setting::where('key', 'is_admin')->first());
    }

    public function test_super_admin_cannot_deactivate_themselves(): void
    {
        $super = $this->makeUser(Role::SUPER_ADMIN, null);
        $this->actingAs($super)->post(route('superadmin.users.toggle-status', $super))->assertSessionHas('error');
        $this->assertTrue($super->fresh()->is_active);
    }

    public function test_super_admin_reports_render_on_any_database(): void
    {
        $super = $this->makeUser(Role::SUPER_ADMIN, null);
        $this->actingAs($super)->get(route('superadmin.reports'))->assertOk();
    }

    public function test_registration_records_privacy_acceptance_and_requires_it(): void
    {
        $this->role(Role::PARENT);
        $a = $this->makeInstitution('AAA');
        $payload = ['name' => 'New Parent', 'email' => 'np@example.test', 'password' => 'Password123', 'password_confirmation' => 'Password123', 'role' => 'parent', 'university_id' => $a['institution']->id];

        $this->post(route('register.submit'), $payload)->assertSessionHasErrors('privacy_consent');
        $this->post(route('register.submit'), $payload + ['privacy_consent' => '1'])->assertRedirect();
        $this->assertNotNull(\App\Models\User::where('email', 'np@example.test')->value('privacy_accepted_at'));
    }

    public function test_registration_cannot_target_a_suspended_institution(): void
    {
        $this->role(Role::PARENT);
        $a = $this->makeInstitution('AAA', ['status' => 'suspended']);
        $this->post(route('register.submit'), ['name' => 'P', 'email' => 'p2@example.test', 'password' => 'Password123', 'password_confirmation' => 'Password123', 'role' => 'parent', 'university_id' => $a['institution']->id, 'privacy_consent' => '1'])
            ->assertSessionHasErrors('university_id');
    }

    public function test_avatars_do_not_call_third_party_services(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->assertStringNotContainsString('ui-avatars.com', $a['student']->user->getAvatarUrl());
    }

    public function test_announcement_form_creates_an_announcement(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->get(route('universityadmin.announcements'))->assertOk()->assertDontSee('coming soon');
        $this->actingAs($a['admin'])->post(route('universityadmin.announcements.store'), [
            'title' => 'Exam timetable', 'content' => 'Out now', 'type' => 'academic', 'target_audience' => 'students', 'priority' => 'normal', 'status' => 'published', 'expires_at' => now()->addMonth()->toDateString(),
        ])->assertRedirect();
        $this->assertDatabaseHas('announcements', ['title' => 'Exam timetable', 'university_id' => $a['institution']->id]);
    }

    public function test_activity_log_records_description_in_the_description_column(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['admin']->logActivity('login', 'User logged in');
        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'description' => 'User logged in', 'entity_type' => null]);
    }
}
