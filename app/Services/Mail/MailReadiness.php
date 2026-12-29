<?php

namespace App\Services\Mail;

/**
 * Whether this installation can really deliver email. MAIL_MAILER=log/array only writes
 * mail to the log or memory, and SMTP without a host (or, for a remote host, without
 * credentials) cannot send; in those cases reports are offered as a download instead.
 */
class MailReadiness
{
    /** @return string|null a plain-language reason mail cannot be sent, or null when it can */
    public function problem(): ?string
    {
        $mailer = (string) config('mail.default');
        $transport = (string) config("mail.mailers.{$mailer}.transport", $mailer);

        if (in_array($transport, ['log', 'array'], true) || $mailer === '') {
            return "email delivery is not set up on this server (MAIL_MAILER={$mailer})";
        }
        if ($transport === 'smtp') {
            $host = trim((string) config("mail.mailers.{$mailer}.host"));
            if ($host === '' || $host === 'null') {
                return 'the outgoing mail server (MAIL_HOST) is not set';
            }
            $local = in_array(strtolower($host), ['127.0.0.1', 'localhost', 'mailpit', 'mailhog', '::1'], true);
            $user = trim((string) config("mail.mailers.{$mailer}.username"));
            if (! $local && ($user === '' || $user === 'null')) {
                return 'the outgoing mail server credentials (MAIL_USERNAME / MAIL_PASSWORD) are not set';
            }
        }
        if (! filter_var((string) config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            return 'the sender address (MAIL_FROM_ADDRESS) is not set';
        }

        return null;
    }
}
