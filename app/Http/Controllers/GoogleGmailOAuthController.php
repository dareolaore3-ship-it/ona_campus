<?php

namespace App\Http\Controllers;

use App\Services\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

final class GoogleGmailOAuthController extends Controller
{
    public function redirect(GoogleOAuthService $oauth): RedirectResponse
    {
        try {
            $state = Str::random(64);
            session(['gmail_oauth_state' => $state]);

            $client = $oauth->client();
            $client->setState($state);

            return redirect()->away($client->createAuthUrl());
        } catch (Throwable) {
            return redirect()->route('landing')->with('error', 'Google authorization is not configured.');
        }
    }

    public function callback(Request $request, GoogleOAuthService $oauth): RedirectResponse
    {
        $expectedState = session()->pull('gmail_oauth_state');
        $providedState = $request->query('state');

        if (! filled($expectedState) || ! is_string($providedState) || ! hash_equals($expectedState, $providedState)) {
            return redirect()->route('landing')->with('error', 'The Google authorization state is invalid or expired.');
        }

        if ($request->query('error')) {
            return redirect()->route('landing')->with('error', 'Google authorization was not completed.');
        }

        $code = $request->query('code');
        if (! is_string($code) || $code === '') {
            return redirect()->route('landing')->with('error', 'Google authorization code is missing.');
        }

        try {
            $tokens = $oauth->exchangeCode($code);

            // Keep the token out of the HTTP response and logs. The short-lived,
            // one-time cache entry is consumed by `gmail:oauth-token` locally.
            Cache::put('gmail.oauth.refresh_token', $tokens['refresh_token'], now()->addMinutes(10));
        } catch (Throwable) {
            return redirect()->route('landing')->with('error', 'Google authorization could not be completed.');
        }

        return redirect()->route('landing')->with('success', 'Google Gmail authorization completed. Store the refresh token in your local environment configuration.');
    }
}
