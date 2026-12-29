<?php

namespace Tests\Unit;

use App\Services\GoogleOAuthService;
use Google\Client;
use RuntimeException;
use Tests\TestCase;

class GoogleOAuthServiceTest extends TestCase
{
    private function configure(): void
    {
        config()->set('services.gmail.client_id', 'client-id');
        config()->set('services.gmail.client_secret', 'client-secret');
        config()->set('services.gmail.redirect_uri', 'http://127.0.0.1:8000/auth/google/callback');
    }

    public function test_client_configures_gmail_scope_and_offline_access(): void
    {
        $this->configure();
        $client = new Client();
        $oauth = new GoogleOAuthService($client);

        $configured = $oauth->client();

        $this->assertSame(['https://www.googleapis.com/auth/gmail.send'], $configured->getScopes());
        $this->assertSame('offline', $configured->getConfig('access_type'));
        $this->assertSame('consent', $configured->getConfig('prompt'));
        $this->assertStringContainsString('client_id=client-id', $oauth->authorizationUrl());
    }

    public function test_missing_configuration_fails_without_exposing_secret(): void
    {
        config()->set('services.gmail.client_id', null);
        config()->set('services.gmail.client_secret', 'do-not-expose');
        config()->set('services.gmail.redirect_uri', null);

        try {
            (new GoogleOAuthService())->authorizationUrl();
            $this->fail('Expected missing configuration exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Gmail OAuth configuration is missing: client_id.', $exception->getMessage());
            $this->assertStringNotContainsString('do-not-expose', $exception->getMessage());
        }
    }

    public function test_missing_refresh_token_is_rejected_after_exchange(): void
    {
        $this->configure();
        $client = $this->createMock(Client::class);
        $client->method('fetchAccessTokenWithAuthCode')->with('authorization-code')->willReturn(['access_token' => 'token']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Google did not return a refresh token.');

        (new GoogleOAuthService($client))->exchangeCode('authorization-code');
    }
}
