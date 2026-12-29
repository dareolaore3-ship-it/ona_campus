<?php

namespace Tests\Feature\Acceptance;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\CalendarEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AssertsDenied;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** Academic calendar: sessions, terms, registration and exam periods, holidays, deadlines; role-scoped views. */
class AcademicCalendarAcceptanceTest extends TestCase
{
    use AssertsDenied, BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    public function test_admin_publishes_dates_and_each_role_sees_its_own(): void
    {
        $a = $this->makeInstitution('AAA', ['slug' => 'aaa-cal', 'public_profile_enabled' => true]);
        $b = $this->makeInstitution('BBB');
        $session = AcademicSession::create(['university_id' => $a['institution']->id, 'name' => '2030/2031', 'code' => $this->year(), 'starts_on' => now()->addDays(2), 'ends_on' => now()->addMonths(10), 'is_current' => true]);
        AcademicTerm::create(['university_id' => $a['institution']->id, 'academic_session_id' => $session->id, 'name' => 'First semester', 'sequence' => 1, 'starts_on' => now()->addDays(3), 'ends_on' => now()->addMonths(4), 'is_current' => true, 'registration_open' => true]);

        $this->actingAs($a['admin']);
        $dates = [
            ['title' => 'Course registration window', 'category' => 'registration', 'audience' => 'students', 'starts_on' => now()->addDays(5)->toDateString(), 'ends_on' => now()->addDays(20)->toDateString(), 'is_public' => 1],
            ['title' => 'First semester examinations', 'category' => 'examination', 'audience' => 'everyone', 'starts_on' => now()->addMonths(3)->toDateString()],
            ['title' => 'Mid-semester break', 'category' => 'holiday', 'audience' => 'everyone', 'starts_on' => now()->addMonths(2)->toDateString()],
            ['title' => 'Result upload deadline', 'category' => 'deadline', 'audience' => 'staff', 'starts_on' => now()->addMonths(4)->toDateString(), 'is_public' => 1],
            ['title' => 'Parents forum', 'category' => 'event', 'audience' => 'parents', 'starts_on' => now()->addDays(40)->toDateString()],
        ];
        foreach ($dates as $date) {
            $this->post(route('universityadmin.academics.calendar.store'), $date)->assertSessionHasNoErrors();
        }
        $this->post(route('universityadmin.academics.calendar.store'), ['title' => 'Bad', 'category' => 'deadline', 'starts_on' => now()->toDateString(), 'ends_on' => now()->subDay()->toDateString()])->assertSessionHasErrors('ends_on');
        $this->assertSame(5, CalendarEntry::count());
        $this->assertFalse(CalendarEntry::where('title', 'Result upload deadline')->value('is_public'), 'Staff-only dates are never public.');

        $this->enrol($a['student'], $a['course']);
        $this->post(route('universityadmin.timetable.store'), ['course_id' => $a['course']->id, 'entry_type' => 'exam', 'exam_date' => now()->addMonths(3)->addDay()->toDateString(), 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'Exam Hall 2', 'academic_year' => $this->year()])->assertSessionHasNoErrors();

        $this->actingAs($a['student']->user)->get(route('calendar'))->assertOk()
            ->assertSee('Course registration window')->assertSee('First semester examinations')->assertSee('Mid-semester break')
            ->assertSee('First semester')->assertSee('Exam Hall 2')
            ->assertDontSee('Result upload deadline')->assertDontSee('Parents forum');
        $this->actingAs($a['lecturer']->user)->get(route('calendar'))->assertOk()
            ->assertSee('Result upload deadline')->assertSee('Mid-semester break')->assertDontSee('Course registration window')->assertDontSee('Parents forum');
        $this->actingAs($a['parent']->user)->get(route('calendar'))->assertOk()
            ->assertSee('Parents forum')->assertSee('Course registration window')->assertDontSee('Result upload deadline');
        $this->actingAs($a['admin'])->get(route('calendar'))->assertOk()->assertSee('Result upload deadline')->assertSee('Parents forum');

        // Other institution sees none of it and cannot delete it.
        $this->actingAs($b['student']->user)->get(route('calendar'))->assertOk()->assertDontSee('Course registration window');
        $entry = CalendarEntry::firstOrFail();
        $this->actingAs($b['admin'])->delete(route('universityadmin.academics.calendar.destroy', $entry))->assertNotFound();
        $this->assertSame(5, CalendarEntry::withoutGlobalScopes()->count());

        // Public website lists only public dates.
        auth()->logout();
        $this->get(route('institutions.show', 'aaa-cal'))->assertOk()->assertSee('Course registration window')->assertDontSee('Result upload deadline');
    }
}
