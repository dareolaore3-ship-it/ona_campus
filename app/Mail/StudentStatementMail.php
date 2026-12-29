<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** A student's statement of result (unofficial transcript) as a PDF attachment. */
class StudentStatementMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<string, mixed> $data the same data the transcript PDF view renders */
    public function __construct(public array $data, public string $pdf)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: sprintf('%s statement of result - %s', $this->data['student']->university?->code ?? brand_name(), $this->data['student']->student_id));
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Hello ' . e($this->data['student']->user?->name) . ',</p><p>Your statement of result from ' . e($this->data['student']->university?->name ?? brand_name()) . ' is attached as a PDF. It lists published results only and is not an official transcript.</p>');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->filename())->withMime('application/pdf')];
    }

    public function filename(): string
    {
        return 'statement-of-result-' . preg_replace('/[^A-Za-z0-9-]/', '-', (string) $this->data['student']->student_id) . '.pdf';
    }
}
