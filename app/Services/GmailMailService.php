<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Symfony\Component\Mime\Email;

final class GmailMailService
{
    public function __construct(private readonly GmailService $gmail) {}

    public function rawMessage(Mailable $mailable, string $recipient): string
    {
        $email = new Email();
        $email->from(sprintf('%s <%s>', config('services.gmail.sender_name'), config('services.gmail.sender_email')))
            ->to($recipient)
            ->subject($mailable->envelope()->subject)
            ->html($mailable->render());

        foreach ($mailable->attachments() as $attachment) {
            $attachment->attachWith(
                fn ($path) => $email->attachFromPath($path, $attachment->as, $attachment->mime),
                fn ($data) => $email->attach($data(), $attachment->as, $attachment->mime),
            );
        }
        return $email->toString();
    }

    public function send(Mailable $mailable, string $recipient): void
    {
        $this->gmail->sendRawMessage($this->rawMessage($mailable, $recipient));
    }
}
