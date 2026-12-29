<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Event;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class PublicSiteAndEnquiriesTest extends TestCase
{
    use BuildsInstitutions, RefreshDatabase;

    public function test_marketing_pages_render_without_legacy_branding_or_invented_claims(): void
    {
        foreach (['landing', 'features', 'about', 'pricing', 'contact', 'privacy', 'terms'] as $route) {
            $response = $this->get(route($route))->assertOk();
            $html = $response->getContent();
            $this->assertStringNotContainsStringIgnoringCase('BOUESTI', $html, "Legacy institution name on {$route}");
            $this->assertStringNotContainsString('Bamidele', $html);
            $this->assertStringNotContainsString('Sarah Johnson', $html, 'Invented team members must not appear');
            $this->assertStringNotContainsString('href="#"', $html, "Dead link on {$route}");
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get(route('landing'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_contact_form_stores_the_enquiry(): void
    {
        $this->post(route('contact.send'), ['name' => 'Ada', 'email' => 'ada@example.test', 'subject' => 'Demo', 'message' => 'Please call me.'])
            ->assertRedirect(route('contact'))->assertSessionHas('success');

        $this->assertDatabaseHas('enquiries', ['email' => 'ada@example.test', 'university_id' => null, 'status' => 'new']);
        $this->assertNotSame(request()->ip(), Enquiry::first()->ip_hash, 'IP is stored only as a salted hash');
    }

    public function test_contact_form_validates_and_rejects_bots(): void
    {
        $this->post(route('contact.send'), ['name' => '', 'email' => 'nope'])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
        $this->post(route('contact.send'), ['name' => 'Bot', 'email' => 'b@example.test', 'subject' => 's', 'message' => 'm', 'website' => 'spam'])->assertSessionHasErrors('website');
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_contact_form_is_rate_limited(): void
    {
        $payload = ['name' => 'Ada', 'email' => 'ada@example.test', 'subject' => 'Demo', 'message' => 'Hi'];
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('contact.send'), $payload)->assertRedirect();
        }
        $this->post(route('contact.send'), $payload)->assertStatus(429);
    }

    public function test_public_institution_page_is_off_by_default_and_shows_only_public_content(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->get(route('institutions.show', $a['institution']->slug))->assertNotFound();

        $a['institution']->update(['public_profile_enabled' => true, 'tagline' => 'Learning for life']);
        Event::create(['university_id' => $a['institution']->id, 'title' => 'Open Day', 'starts_at' => now()->addWeek(), 'audience' => 'all', 'is_public' => true, 'status' => 'published']);
        Event::create(['university_id' => $a['institution']->id, 'title' => 'Staff-only Retreat', 'starts_at' => now()->addWeek(), 'audience' => 'staff', 'is_public' => false, 'status' => 'published']);

        $this->get(route('institutions.show', $a['institution']->slug))
            ->assertOk()
            ->assertSee('Learning for life')
            ->assertSee('Open Day')
            ->assertDontSee('Staff-only Retreat')
            ->assertDontSee($a['student']->student_id)
            ->assertDontSee($a['student']->user->name);
    }

    public function test_enquiries_reach_only_the_addressed_institution(): void
    {
        $a = $this->makeInstitution('AAA', ['public_profile_enabled' => true]);
        $b = $this->makeInstitution('BBB', ['public_profile_enabled' => true]);

        $this->post(route('institutions.enquire', $a['institution']->slug), ['name' => 'P', 'email' => 'p@example.test', 'subject' => 'Admissions', 'message' => 'When?'])->assertRedirect();
        $enquiry = Enquiry::firstOrFail();
        $this->assertSame($a['institution']->id, $enquiry->university_id);

        $this->actingAs($a['admin'])->get(route('universityadmin.enquiries'))->assertOk()->assertSee('Admissions');
        $this->actingAs($b['admin'])->get(route('universityadmin.enquiries'))->assertOk()->assertDontSee('Admissions');
        $this->actingAs($b['admin'])->post(route('universityadmin.enquiries.status', $enquiry), ['status' => 'closed'])->assertNotFound();
        $this->actingAs($a['admin'])->post(route('universityadmin.enquiries.status', $enquiry), ['status' => 'closed'])->assertRedirect();
        $this->assertSame('closed', $enquiry->fresh()->status);
    }

    public function test_super_admin_sees_platform_enquiries(): void
    {
        Enquiry::create(['name' => 'X', 'email' => 'x@example.test', 'subject' => 'Platform question', 'message' => 'm']);
        $super = $this->makeUser(Role::SUPER_ADMIN, null);
        $this->actingAs($super)->get(route('superadmin.enquiries'))->assertOk()->assertSee('Platform question');
    }
}
