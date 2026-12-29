<?php

namespace App\Mail;

use App\Models\ParentModel;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ParentAcademicReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ParentModel $parent,
        public Student $student,
        public string $academicYear,
        public string $semester,
        public array $report,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf(
                '%s Academic Report - %s - %s - Semester %s',
                $this->report['institution']['code'] ?? $this->report['institution']['name'] ?? brand_name(),
                $this->report['student']['name'] ?? $this->student->user?->name,
                $this->academicYear,
                $this->semester,
            ),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.parent-academic-report');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(
            fn () => app(\App\Services\ParentAcademicReportPdfService::class)->generate($this->report),
            $this->pdfFilename(),
        )->withMime('application/pdf')];
    }

    public function pdfFilename(): string
    {
        $safe = static fn (string $value): string => trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $value), '-_');
        return sprintf('%s-Academic-Report-%s-%s-Semester-%s.pdf', $safe((string) ($this->report['institution']['code'] ?? 'Ona')), $safe($this->report['student']['student_id'] ?? $this->student->student_id), $safe($this->academicYear), $safe($this->semester));
    }
}
