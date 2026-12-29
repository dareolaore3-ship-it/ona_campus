<?php

namespace Tests\Feature\Acceptance;

use App\Models\Announcement;
use App\Models\Enquiry;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\GalleryImage;
use App\Models\Post;
use App\Models\Programme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** The institution website is built from that institution's own records only. */
class PublicWebsiteTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function site(): array
    {
        $a = $this->makeInstitution('AAA', ['slug' => 'aaa-site', 'public_profile_enabled' => true, 'tagline' => 'Learning for service', 'description' => 'A demonstration institution.', 'city' => 'Ibadan', 'email' => 'info@aaa.example.test']);
        $a['institution']->putSettings(['admissions_open' => true]);
        $faculty = Faculty::create(['university_id' => $a['institution']->id, 'name' => 'Faculty of Science', 'code' => 'SCI', 'is_active' => true]);
        $a['department']->update(['faculty_id' => $faculty->id, 'name' => 'Computer Science']);
        Programme::create(['university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'name' => 'B.Sc. Computer Science', 'code' => 'BSC-CSC', 'award' => 'B.Sc.', 'duration_years' => 4, 'is_active' => true, 'admissions_open' => true]);
        Post::create(['university_id' => $a['institution']->id, 'author_id' => $a['admin']->id, 'type' => 'news', 'title' => 'New laboratory opens', 'slug' => 'new-laboratory-opens', 'body' => "First paragraph.\n\nSecond paragraph.", 'published_at' => now()->subDay()]);
        Post::create(['university_id' => $a['institution']->id, 'author_id' => $a['admin']->id, 'type' => 'campus_life', 'title' => 'Inter-hall football final', 'slug' => 'inter-hall-football-final', 'body' => 'Report.', 'published_at' => now()->subDay()]);
        Post::create(['university_id' => $a['institution']->id, 'author_id' => $a['admin']->id, 'type' => 'news', 'title' => 'Embargoed draft', 'slug' => 'embargoed-draft', 'body' => 'x']);
        Event::create(['university_id' => $a['institution']->id, 'created_by' => $a['admin']->id, 'title' => 'Open day', 'starts_at' => now()->addWeek(), 'audience' => 'all', 'is_public' => true, 'status' => 'published']);
        Event::create(['university_id' => $a['institution']->id, 'created_by' => $a['admin']->id, 'title' => 'Staff retreat', 'starts_at' => now()->addWeek(), 'audience' => 'staff', 'is_public' => false, 'status' => 'published']);

        return $a;
    }

    public function test_every_public_page_renders_from_the_institutions_records(): void
    {
        $a = $this->site();
        $b = $this->makeInstitution('BBB', ['slug' => 'bbb-site', 'public_profile_enabled' => true]);
        Post::create(['university_id' => $b['institution']->id, 'author_id' => $b['admin']->id, 'type' => 'news', 'title' => 'Other campus story', 'slug' => 'other-campus-story', 'body' => 'x', 'published_at' => now()]);

        $this->get(route('institutions.show', 'aaa-site'))->assertOk()
            ->assertSee('Learning for service')->assertSee('B.Sc. Computer Science')->assertSee('New laboratory opens')->assertSee('Open day')
            ->assertSee('Applications are open')->assertSee('Illustrative photo')
            ->assertDontSee('Embargoed draft')->assertDontSee('Staff retreat')->assertDontSee('Other campus story');
        $this->get(route('institutions.academics', 'aaa-site'))->assertOk()->assertSee('Faculty of Science')->assertSee('Computer Science')->assertSee($a['course']->code);
        $this->get(route('institutions.admissions', 'aaa-site'))->assertOk()->assertSee('B.Sc. Computer Science')->assertSee('How admission works');
        $this->get(route('institutions.news', 'aaa-site'))->assertOk()->assertSee('New laboratory opens')->assertDontSee('Embargoed draft');
        $this->get(route('institutions.post', ['aaa-site', 'new-laboratory-opens']))->assertOk()->assertSee('Second paragraph.');
        $this->get(route('institutions.post', ['aaa-site', 'embargoed-draft']))->assertNotFound();
        $this->get(route('institutions.post', ['aaa-site', 'other-campus-story']))->assertNotFound();
        $this->get(route('institutions.events', 'aaa-site'))->assertOk()->assertSee('Open day')->assertDontSee('Staff retreat');
        $this->get(route('institutions.campus-life', 'aaa-site'))->assertOk()->assertSee('Inter-hall football final');
        $this->get(route('institutions.gallery', 'aaa-site'))->assertOk()->assertSee('not of this institution');
        $this->get(route('institutions.contact', 'aaa-site'))->assertOk()->assertSee('info@aaa.example.test');
        $this->get(route('institutions.programmes', 'aaa-site'))->assertOk();
        $this->get(route('institutions.alumni', 'aaa-site'))->assertOk();
    }

    public function test_own_gallery_replaces_illustrative_photos_and_public_announcements_show(): void
    {
        $a = $this->site();
        GalleryImage::create(['university_id' => $a['institution']->id, 'uploaded_by' => $a['admin']->id, 'title' => 'Main gate', 'image_path' => 'images/campus/senate-building.jpg', 'credit' => 'Institution media unit', 'is_published' => true]);
        Announcement::create(['university_id' => $a['institution']->id, 'title' => 'Resumption date announced', 'content' => 'Students resume on Monday.', 'is_public' => true, 'status' => 'published', 'user_id' => $a['admin']->id, 'target_audience' => 'all', 'type' => 'general', 'priority' => 'normal']);
        $this->get(route('institutions.gallery', 'aaa-site'))->assertOk()->assertSee('Main gate')->assertSee('Institution media unit')->assertDontSee('not of this institution');
        $this->get(route('institutions.news', 'aaa-site'))->assertOk()->assertSee('Resumption date announced');
    }

    public function test_enquiries_are_persisted_for_the_right_institution_and_hidden_profiles_404(): void
    {
        $a = $this->site();
        $this->post(route('institutions.enquire', 'aaa-site'), ['name' => 'Prospective Parent', 'email' => 'parent@example.test', 'subject' => 'School fees', 'message' => 'What are the fees for 100 level?'])->assertSessionHas('success');
        $this->assertDatabaseHas('enquiries', ['university_id' => $a['institution']->id, 'subject' => 'School fees']);
        // Honeypot.
        $this->post(route('institutions.enquire', 'aaa-site'), ['name' => 'Bot', 'email' => 'b@example.test', 'subject' => 'x', 'message' => 'y', 'website' => 'spam'])->assertSessionHasErrors('website');
        $this->assertSame(1, Enquiry::withoutGlobalScopes()->count());

        $this->actingAs($a['admin'])->get(route('universityadmin.enquiries'))->assertOk()->assertSee('School fees');
        $b = $this->makeInstitution('BBB');
        $this->actingAs($b['admin'])->get(route('universityadmin.enquiries'))->assertOk()->assertDontSee('School fees');

        auth()->logout();
        $hidden = $this->makeInstitution('CCC', ['slug' => 'ccc-hidden', 'public_profile_enabled' => false]);
        $this->get(route('institutions.show', 'ccc-hidden'))->assertNotFound();
        $this->get(route('institutions.news', 'ccc-hidden'))->assertNotFound();
        $this->post(route('institutions.enquire', 'ccc-hidden'), ['name' => 'A', 'email' => 'a@example.test', 'subject' => 'x', 'message' => 'y'])->assertNotFound();
    }
}
