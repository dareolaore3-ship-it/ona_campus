<?php

namespace Tests\Feature\Platform;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class AuthAndSettingsPagesTest extends TestCase
{
    use RefreshDatabase, BuildsInstitutions;

    public function test_auth_pages_render_with_labelled_fields(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('for="identifier"', false)->assertSee('id="identifier"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee(route('password.request'), false);
        $this->get(route('register'))->assertOk()
            ->assertSee('<legend class="form-label">I am registering as</legend>', false)
            ->assertSee('name="role" value="parent"', false)
            ->assertDontSee('value="student"', false);
        $this->get(route('password.request'))->assertOk()->assertSee('Email me a reset link');
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@example.test']))->assertOk()
            ->assertSee('value="abc"', false)->assertSee('a@example.test');
    }

    public function test_failed_sign_in_marks_the_field_invalid_and_announces_the_error(): void
    {
        $this->from(route('login'))->post(route('login'), ['identifier' => 'nobody@example.test', 'password' => 'wrong'])
            ->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('aria-invalid="true"', false)->assertSee('role="alert"', false);
    }

    public function test_settings_pages_render_for_each_role(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->get(route('profile.edit'))->assertOk()
            ->assertSee('only your institution')->assertSee(route('notifications.preferences'), false);
        $this->actingAs($a['student']->user)->get(route('student.profile'))->assertOk()
            ->assertSee('for="date_of_birth"', false)->assertSee($a['student']->student_id);
        $this->actingAs($a['parent']->user)->get(route('parent.profile'))->assertOk()
            ->assertSee('for="emergency_contact"', false)->assertSee(route('profile.edit'), false);
        $this->actingAs($a['parent']->user)->get(route('profile.edit'))->assertOk()->assertSee('Delete account permanently');
    }
}
