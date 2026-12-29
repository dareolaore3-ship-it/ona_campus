<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class EventsModuleTest extends TestCase
{
    use BuildsInstitutions, RefreshDatabase;

    public function test_admin_creates_updates_and_deletes_events_with_audit_trail(): void
    {
        $a = $this->makeInstitution('AAA');

        $this->actingAs($a['admin'])->post(route('universityadmin.events.store'), [
            'title' => 'Matriculation', 'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'audience' => 'students', 'venue' => 'Main hall',
        ])->assertRedirect(route('universityadmin.events'));
        $event = Event::firstOrFail();
        $this->assertSame($a['institution']->id, $event->university_id);

        $this->actingAs($a['admin'])->put(route('universityadmin.events.update', $event), [
            'title' => 'Matriculation 2027', 'starts_at' => now()->addDays(4)->format('Y-m-d\TH:i'), 'audience' => 'all', 'is_public' => '1',
        ])->assertRedirect();
        $this->assertTrue($event->fresh()->is_public);

        $this->actingAs($a['admin'])->delete(route('universityadmin.events.destroy', $event))->assertRedirect();
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseHas('activity_logs', ['action' => 'deleted', 'entity_type' => Event::class]);
    }

    public function test_event_validation(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->post(route('universityadmin.events.store'), [
            'title' => '', 'starts_at' => 'tomorrow-ish', 'audience' => 'aliens', 'ends_at' => '2000-01-01',
        ])->assertSessionHasErrors(['title', 'starts_at', 'audience']);
    }

    public function test_admin_cannot_touch_another_institutions_events(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $event = Event::create(['university_id' => $b['institution']->id, 'title' => 'B only', 'starts_at' => now()->addDay(), 'audience' => 'all']);

        $this->actingAs($a['admin'])->delete(route('universityadmin.events.destroy', $event))->assertNotFound();
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_members_see_only_events_for_their_audience_and_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        Event::create(['university_id' => $a['institution']->id, 'title' => 'Student Fair', 'starts_at' => now()->addDay(), 'audience' => 'students']);
        Event::create(['university_id' => $a['institution']->id, 'title' => 'Parents Forum', 'starts_at' => now()->addDay(), 'audience' => 'parents']);
        Event::create(['university_id' => $b['institution']->id, 'title' => 'Other Campus Gala', 'starts_at' => now()->addDay(), 'audience' => 'all']);
        Event::create(['university_id' => $a['institution']->id, 'title' => 'Draft Plan', 'starts_at' => now()->addDay(), 'audience' => 'all', 'status' => 'draft']);

        $this->actingAs($a['student']->user)->get(route('events.index'))->assertOk()
            ->assertSee('Student Fair')->assertDontSee('Parents Forum')->assertDontSee('Other Campus Gala')->assertDontSee('Draft Plan');
        $this->actingAs($a['parent']->user)->get(route('events.index'))->assertOk()
            ->assertSee('Parents Forum')->assertDontSee('Student Fair');
    }

    public function test_non_admins_cannot_manage_events(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['student']->user)->post(route('universityadmin.events.store'), ['title' => 'x', 'starts_at' => now(), 'audience' => 'all'])->assertForbidden();
    }
}
