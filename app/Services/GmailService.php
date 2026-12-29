<?php

namespace App\Services;

use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use RuntimeException;

final class GmailService
{
    public const SEND_SCOPE = 'https://www.googleapis.com/auth/gmail.send';

    public function __construct(private readonly ?Client $client = null, private readonly ?Gmail $gmail = null) {}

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
        // The access token is intentionally empty here. GmailService does not
        // refresh or contact Google until a future send operation is invoked.
        $client->setAccessToken(['access_token' => '', 'refresh_token' => (string) config('services.gmail.refresh_token')]);
        return $client;
    }

    public function api(): Gmail
    {
        $this->assertConfigured();
        return $this->gmail ?? new Gmail($this->client());
    }

    public function sendRawMessage(string $rawMessage): Message
    {
        $message = new Message();
        $message->setRaw(rtrim(strtr(base64_encode($rawMessage), '+/', '-_'), '='));
        return $this->api()->users_messages->send('me', $message);
    }

    private function assertConfigured(): void
    {
        if (! config('services.gmail.enabled')) throw new RuntimeException('Gmail integration is disabled.');
        foreach (['client_id', 'client_secret', 'redirect_uri', 'sender_email', 'refresh_token'] as $key) {
            if (! filled(config("services.gmail.{$key}"))) throw new RuntimeException("Gmail configuration is missing: {$key}.");
        }
    }
}
