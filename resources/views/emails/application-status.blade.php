<!doctype html>
<html lang="en"><body style="font-family:Arial,sans-serif;color:#1c2321;line-height:1.6;max-width:560px">
<p>Dear {{ $application->first_name }},</p>
@switch($status)
    @case('admitted')
        <p>Congratulations. {{ $institution->name }} has offered you admission{{ $programme ? ' to ' . $programme : '' }}.</p>
        <p>You can download your admission letter from the tracking page. The registry will contact you about the next steps to complete your enrolment.</p>
        @break
    @case('rejected')
        <p>Thank you for applying to {{ $institution->name }}{{ $programme ? ' for ' . $programme : '' }}. After careful review, we are unable to offer you admission at this time.</p>
        <p>If you have questions about this decision, please contact the registry.</p>
        @break
    @case('under_review')
        <p>Your application to {{ $institution->name }}{{ $programme ? ' for ' . $programme : '' }} is now being reviewed by the registry. We will email you again when a decision is made.</p>
        @break
    @case('withdrawn')
        <p>Your application to {{ $institution->name }} has been withdrawn. If you did not expect this, please contact the registry.</p>
        @break
    @default
        <p>The status of your application to {{ $institution->name }} is now: <strong>{{ $statusLabel }}</strong>.</p>
@endswitch
<p style="margin:20px 0"><a href="{{ $trackUrl }}" style="background:#14532d;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none">Track your application</a></p>
<p style="color:#4b5563;font-size:14px">Reference: <strong>{{ $application->reference }}</strong>. You will need it and this email address to sign in to the tracking page.</p>
<p style="color:#6b7280;font-size:12px">Sent by {{ $institution->name }} through {{ config('brand.name', 'Ona Campus') }}. You received this because you applied for admission.</p>
</body></html>
