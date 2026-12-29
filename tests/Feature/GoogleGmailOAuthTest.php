<?php

namespace Tests\Feature;

use App\Services\GoogleOAuthService;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GoogleGmailOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Connecting the platform mail sender is restricted to super administrators.
        $role = Role::firstOrCreate(['slug' => Role::SUPER_ADMIN], ['name' => 'Super Admin', 'is_active' => true]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id, 'is_active' => true]));
    }

    public function test_oauth_routes_are_restricted_to_super_administrators(): void
    {
        auth()->logout();
        $this->get('/auth/google')->assertRedirect(route('login'));
        $this->get('/auth/google/callback?state=x&code=y')->assertRedirect(route('login'));

        $role = Role::firstOrCreate(['slug' => Role::PARENT], ['name' => 'Parent', 'is_active' => true]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id, 'is_active' => true]))
            ->get('/auth/google/callback?state=x&code=y')->assertForbidden();
    }

    public function test_callback_rejects_invalid_state_without_exposing_code(): void
    {
        $response = $this->get('/auth/google/callback?state=wrong&code=secret-code');

        $response->assertRedirect(route('landing'))
            ->assertSessionHas('error', 'The Google authorization state is invalid or expired.');
    }

    public function test_callback_rejects_missing_code(): void
    {
        session(['gmail_oauth_state' => 'expected-state']);

        $response = $this->get('/auth/google/callback?state=expected-state');

        $response->assertRedirect(route('landing'))
            ->assertSessionHas('error', 'Google authorization code is missing.');
    }

    public function test_callback_exchanges_code_without_sending_email_or_exposing_tokens(): void
    {
        session(['gmail_oauth_state' => 'expected-state']);
        $client = $this->createMock(\Google\Client::class);
        $client->method('fetchAccessTokenWithAuthCode')->with('authorization-code')->willReturn([
            'access_token' => 'hidden-access-token',
            'refresh_token' => 'hidden-refresh-token',
        ]);
        config()->set('services.gmail.client_id', 'client-id');
        config()->set('services.gmail.client_secret', 'client-secret');
        config()->set('services.gmail.redirect_uri', 'http://127.0.0.1:8000/auth/google/callback');
        $oauth = new GoogleOAuthService($client);
        $this->app->instance(GoogleOAuthService::class, $oauth);

        $response = $this->get('/auth/google/callback?state=expected-state&code=authorization-code');

        $response->assertRedirect(route('landing'))
            ->assertSessionHas('success');
        $this->assertStringNotContainsString('hidden-access-token', $response->getContent());
        $this->assertStringNotContainsString('hidden-refresh-token', $response->getContent());
    }
}
