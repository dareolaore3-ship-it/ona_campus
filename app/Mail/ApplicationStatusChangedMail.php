<?php

namespace App\Mail;

use App\Models\AdmissionApplication;
use App\Models\University;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells an applicant their application moved to a new stage. Internal registry
 * notes are never included; the applicant follows up on the tracking page.
 */
class ApplicationStatusChangedMail extends Mailable
{
    use Queueable;

    public function __construct(public AdmissionApplication $application, public University $institution, public string $status)
    {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->status) {
            'admitted' => "You have been offered admission to {$this->institution->name}",
            'rejected' => "Update on your application to {$this->institution->name}",
            'under_review' => "Your application to {$this->institution->name} is under review",
            default => "Your application to {$this->institution->name} was updated",
        };

        return new Envelope(subject: $subject . " ({$this->application->reference})");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-status', with: [
            'statusLabel' => AdmissionApplication::STATUSES[$this->status] ?? $this->status,
            'trackUrl' => route('admissions.track', ['reference' => $this->application->reference]),
            'programme' => $this->application->programme?->name,
        ]);
    }
}
