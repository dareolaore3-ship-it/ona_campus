<?php

namespace Tests\Feature\Platform;

use App\Models\AlumniProfile;
use App\Models\Notification;
use App\Models\Role;
use App\Services\Notifications\Notifier;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class NotificationsAlumniAndPagesTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    public function test_preferences_suppress_categories_and_dedupe_keys_prevent_repeats(): void
    {
        $a = $this->makeInstitution('AAA');
        $user = $a['student']->user;
        $notifier = app(Notifier::class);
        $notifier->send($user, 'fees', 'One', 'Body', ['dedupe_key' => 'k1']);
        $notifier->send($user, 'fees', 'One again', 'Body', ['dedupe_key' => 'k1']);
        $this->assertSame(1, Notification::where('user_id', $user->id)->count());

        $this->actingAs($user)->put(route('notifications.preferences.update'), ['prefs' => ['fees' => ['email' => 1], 'results' => ['in_app' => 1]]])->assertSessionHas('success');
        $notifier->send($user, 'fees', 'Muted', 'Body');
        $notifier->send($user, 'results', 'Still on', 'Body');
        $this->assertDatabaseMissing('notifications', ['title' => 'Muted']);
        $this->assertDatabaseHas('notifications', ['title' => 'Still on']);
    }

    public function test_notification_centre_opens_only_own_notifications_and_marks_all_read(): void
    {
        $a = $this->makeInstitution('AAA');
        $mine = Notification::create(['user_id' => $a['student']->user_id, 'title' => 'Mine', 'message' => 'm', 'action_url' => 'https://evil.example/phish']);
        $theirs = Notification::create(['user_id' => $a['admin']->id, 'title' => 'Theirs', 'message' => 'm']);
        $this->actingAs($a['student']->user)->get(route('notifications.index'))->assertOk()->assertSee('Mine')->assertDontSee('Theirs');
        $this->get(route('notifications.go', $theirs))->assertNotFound();
        $this->get(route('notifications.go', $mine))->assertRedirect(route('notifications.index'));
        $this->assertTrue($mine->fresh()->is_read);
        Notification::create(['user_id' => $a['student']->user_id, 'title' => 'Another', 'message' => 'm']);
        $this->post(route('notifications.read-all'))->assertSessionHas('success');
        $this->assertSame(0, Notification::where('user_id', $a['student']->user_id)->where('is_read', false)->count());
    }

    public function test_alumni_directory_lists_only_consenting_graduates_without_private_fields(): void
    {
        $a = $this->makeInstitution('AAA', ['public_profile_enabled' => true]);
        $this->actingAs($a['student']->user)->get(route('alumni.profile'))->assertForbidden();
        $a['student']->update(['enrollment_status' => 'graduated']);

        $this->actingAs($a['student']->user->fresh())->put(route('alumni.profile.update'), ['graduation_year' => 2025, 'current_role' => 'Analyst', 'directory_consent' => 1])->assertSessionHas('success');
        $hidden = $this->makeUser(Role::STUDENT, $a['institution'], ['name' => 'Private Graduate']);
        AlumniProfile::create(['university_id' => $a['institution']->id, 'user_id' => $hidden->id, 'directory_consent' => false]);

        $this->get(route('institutions.alumni', $a['institution']->slug))->assertOk()
            ->assertSee($a['student']->user->name)->assertSee('Analyst')
            ->assertDontSee('Private Graduate')->assertDontSee($a['student']->student_id)->assertDontSee($a['student']->user->email);

        $this->actingAs($a['student']->user->fresh())->put(route('alumni.profile.update'), ['graduation_year' => 2025])->assertSessionHas('success');
        $this->get(route('institutions.alumni', $a['institution']->slug))->assertDontSee('Analyst');
    }

    public function test_every_new_page_renders_for_its_role(): void
    {
        $a = $this->makeInstitution('AAA', ['public_profile_enabled' => true]);
        $this->fivePointScale($a['institution']);
        $this->enrol($a['student'], $a['course']);
        $this->linkParent($a['parent'], $a['student']);
        $bursar = $this->makeUser(Role::BURSAR, $a['institution']);
        $registrar = $this->makeUser(Role::REGISTRAR, $a['institution']);

        $pages = [
            [$a['admin'], ['universityadmin.academics', 'universityadmin.academics.settings', 'universityadmin.grading', 'universityadmin.results.review', 'universityadmin.attendance.report', 'universityadmin.audit-log', 'registry.dashboard', 'registry.admissions', 'registry.registrations', 'finance.index', 'finance.setup', 'notifications.index', 'notifications.preferences', 'calendar', 'universityadmin.dashboard', 'universityadmin.courses']],
            [$bursar, ['finance.index', 'finance.setup', 'notifications.index']],
            [$registrar, ['registry.dashboard', 'registry.admissions', 'registry.registrations']],
            [$a['lecturer']->user, ['lecturer.registers', 'lecturer.dashboard', 'calendar']],
            [$a['student']->user, ['student.transcript', 'student.attendance.summary', 'student.fees', 'calendar', 'student.dashboard', 'notifications.index']],
            [$a['parent']->user, ['parent.fees', 'parent.dashboard', 'notifications.index']],
        ];
        foreach ($pages as [$user, $routes]) {
            foreach ($routes as $route) {
                $this->actingAs($user)->get(route($route))->assertOk();
            }
        }
        $this->actingAs($a['admin'])->get(route('universityadmin.courses.show', $a['course']))->assertOk();
        $this->get(route('registry.students.show', $a['student']))->assertOk();
        $this->actingAs($a['lecturer']->user)->get(route('lecturer.gradebook', $a['course']))->assertOk();
        $this->actingAs($a['parent']->user)->get(route('parent.children.timetable', $a['student']))->assertOk();
        auth()->logout();
        foreach (['landing', 'features', 'admissions.track'] as $route) {
            $this->get(route($route))->assertOk();
        }
        foreach (['institutions.show', 'institutions.programmes', 'institutions.apply', 'institutions.alumni'] as $route) {
            $this->get(route($route, $a['institution']->slug))->assertOk();
        }
    }

    public function test_roles_cannot_open_each_others_new_areas(): void
    {
        $a = $this->makeInstitution('AAA');
        $bursar = $this->makeUser(Role::BURSAR, $a['institution']);
        $this->actingAs($bursar)->get(route('registry.admissions'))->assertForbidden();
        $this->actingAs($bursar)->get(route('universityadmin.grading'))->assertForbidden();
        $this->actingAs($a['student']->user)->get(route('finance.index'))->assertForbidden();
        $this->actingAs($a['lecturer']->user)->get(route('universityadmin.results.review'))->assertForbidden();
        $this->actingAs($a['parent']->user)->get(route('parent.children.timetable', $a['student']))->assertForbidden();
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        try {
            app(UserSeeder::class)->run();
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
