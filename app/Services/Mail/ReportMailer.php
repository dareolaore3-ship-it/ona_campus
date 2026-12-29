<?php

namespace App\Services\Mail;

use App\Models\ReportDelivery;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a report Mailable (PDF attached) through Laravel's mail system and records the
 * attempt. Never throws: an unconfigured mailer or a transport failure is logged, stored
 * as the delivery status, and reported back so the page can offer the download instead.
 */
class ReportMailer
{
    public function __construct(private readonly MailReadiness $readiness)
    {
    }

    public function send(User $by, string $recipient, Mailable $mail, string $report, array $context = []): ReportDelivery
    {
        $delivery = ReportDelivery::create([
            'university_id' => $by->university_id,
            'user_id' => $by->id,
            'student_id' => $context['student_id'] ?? null,
            'report' => $report,
            'recipient' => $recipient,
            'academic_year' => $context['academic_year'] ?? null,
            'semester' => $context['semester'] ?? null,
            'status' => ReportDelivery::FAILED,
        ]);

        if ($problem = $this->readiness->problem()) {
            Log::warning('Report email not sent: mail is not configured.', ['delivery_id' => $delivery->id, 'report' => $report, 'reason' => $problem]);
            $delivery->update(['status' => ReportDelivery::NOT_CONFIGURED, 'error' => $problem]);

            return $delivery;
        }

        try {
            Mail::to($recipient)->send($mail);
            $delivery->update(['status' => ReportDelivery::SENT]);
        } catch (\Throwable $e) {
            Log::error('Report email failed to send.', ['delivery_id' => $delivery->id, 'report' => $report, 'exception' => $e::class, 'message' => $e->getMessage()]);
            $delivery->update(['status' => ReportDelivery::FAILED, 'error' => mb_substr($e::class . ': ' . $e->getMessage(), 0, 500)]);
        }

        return $delivery;
    }

    /** The message shown to the user for a delivery outcome. */
    public function message(ReportDelivery $delivery): array
    {
        return match ($delivery->status) {
            ReportDelivery::SENT => ['success', "The report was emailed to {$delivery->recipient} with the PDF attached."],
            ReportDelivery::NOT_CONFIGURED => ['info', 'Email is not set up on this server yet, so nothing was sent. You can download the PDF instead.'],
            default => ['error', "We couldn't send the email just now. The problem has been logged for your administrator; you can download the PDF instead."],
        };
    }
}
