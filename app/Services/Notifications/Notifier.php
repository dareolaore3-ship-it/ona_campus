<?php

namespace App\Services\Notifications;

use App\Mail\PlatformNotificationMail;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Single entry point for in-app (and optional email) notifications.
 *
 * - Honors each user's per-category preferences.
 * - A dedupe key makes a notification idempotent per user (the database has a
 *   unique index on user_id + dedupe_key), so retries and repeated actions do
 *   not spam anyone.
 * - Email is sent only when the user opted in AND a real mailer is configured;
 *   failures are logged, never shown as success.
 */
class Notifier
{
    public function send(User|int $user, string $category, string $title, string $message, array $options = []): ?Notification
    {
        $userId = $user instanceof User ? $user->id : $user;
        $pref = NotificationPreference::where('user_id', $userId)->where('category', $category)->first();
        $inApp = $pref?->in_app ?? true;
        $email = $pref?->email ?? false;

        $dedupe = $options['dedupe_key'] ?? null;
        if ($dedupe && Notification::where('user_id', $userId)->where('dedupe_key', $dedupe)->exists()) {
            return null;
        }

        $notification = null;
        if ($inApp) {
            try {
                $notification = Notification::create([
                    'user_id' => $userId,
                    'title' => $title,
                    'message' => $message,
                    'type' => $options['type'] ?? 'info',
                    'channel' => 'in_app',
                    'category' => $category,
                    'dedupe_key' => $dedupe,
                    'action_url' => $options['url'] ?? null,
                    'action_text' => $options['action_text'] ?? null,
                    'sender_id' => $options['sender_id'] ?? auth()->id(),
                    'metadata' => $options['metadata'] ?? null,
                ]);
            } catch (QueryException $e) {
                // Lost a race on the unique dedupe index: the notification already exists.
                if (! $dedupe) {
                    throw $e;
                }

                return null;
            }
        }

        if ($email && ! in_array(config('mail.default'), ['array', 'log', null], true)) {
            $address = $user instanceof User ? $user->email : User::whereKey($userId)->value('email');
            try {
                Mail::to($address)->send(new PlatformNotificationMail($title, $message, $options['url'] ?? null));
            } catch (\Throwable $e) {
                Log::warning('Notification email failed', ['user_id' => $userId, 'category' => $category, 'error' => $e->getMessage()]);
            }
        }

        return $notification;
    }

    /** @param iterable<User|int> $users */
    public function sendMany(iterable $users, string $category, string $title, string $message, array $options = []): int
    {
        $sent = 0;
        foreach ($users as $user) {
            $id = $user instanceof User ? $user->id : $user;
            $opts = $options;
            if (isset($options['dedupe_key'])) {
                $opts['dedupe_key'] = $options['dedupe_key'];
            }
            $sent += $this->send($user, $category, $title, $message, $opts) ? 1 : 0;
        }

        return $sent;
    }
}
