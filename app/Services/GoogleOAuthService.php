<?php

namespace App\Services;

use Google\Client;
use RuntimeException;

final class GoogleOAuthService
{
    public const SEND_SCOPE = 'https://www.googleapis.com/auth/gmail.send';

    public function __construct(private readonly ?Client $client = null) {}

    public function client(): Client
    {
        $this->assertConfigured();

        $client = $this->client ?? new Client();
        $client->setClientId((string) config('services.gmail.client_id'));
        $client->setClientSecret((string) config('services.gmail.client_secret'));
        $client->setRedirectUri((string) config('services.gmail.redirect_uri'));
        $client->setScopes([self::SEND_SCOPE]);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client;
    }

    public function authorizationUrl(): string
    {
        return $this->client()->createAuthUrl();
    }

    /** @return array<string, mixed> */
    public function exchangeCode(string $authorizationCode): array
    {
        if ($authorizationCode === '') {
            throw new RuntimeException('Google authorization code is missing.');
        }

        $tokens = $this->client()->fetchAccessTokenWithAuthCode($authorizationCode);

        if (! is_array($tokens) || isset($tokens['error'])) {
            throw new RuntimeException('Google authorization could not be completed.');
        }

        if (! filled($tokens['refresh_token'] ?? null)) {
            throw new RuntimeException('Google did not return a refresh token. Please authorize again.');
        }

        return $tokens;
    }

    private function assertConfigured(): void
    {
        foreach (['client_id', 'client_secret', 'redirect_uri'] as $key) {
            if (! filled(config("services.gmail.{$key}"))) {
                throw new RuntimeException("Gmail OAuth configuration is missing: {$key}.");
            }
        }
    }
}
