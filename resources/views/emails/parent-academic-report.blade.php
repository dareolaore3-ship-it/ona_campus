<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Report · {{ $report['institution']['name'] ?? brand_name() }}</title>
</head>
<body style="margin:0;background:#f3f5f7;color:#1f2937;font-family:Arial,Helvetica,sans-serif;line-height:1.5;">
<div style="max-width:760px;margin:0 auto;padding:24px 12px;">
    <div style="background:#ffffff;border:1px solid #dbe2ea;">
        <div style="border-bottom:3px solid #173b68;padding:28px 32px 22px;">
            <div style="color:#173b68;font-size:12px;font-weight:bold;letter-spacing:2px;">{{ $report['institution']['code'] ?? brand_name() }}</div>
            <div style="color:#4b5563;font-size:14px;margin-top:4px;">{{ $report['institution']['name'] ?? brand_name() }}</div>
            <div style="color:#173b68;font-size:22px;font-weight:bold;letter-spacing:1px;margin-top:22px;text-transform:uppercase;">Academic Report</div>
        </div>
        <div style="padding:28px 32px;">
            <p style="margin-top:0;">Dear Parent/Guardian,</p>
            <p>The academic report for your ward has been prepared for the selected academic period.</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:24px 0;border-top:1px solid #e5e7eb;">
                <tr><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;font-size:12px;font-weight:bold;text-transform:uppercase;width:42%;">Student name</td><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;">{{ $report['student']['name'] }}</td></tr>
                <tr><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;font-size:12px;font-weight:bold;text-transform:uppercase;">Student ID</td><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;">{{ $report['student']['student_id'] }}</td></tr>
                <tr><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;font-size:12px;font-weight:bold;text-transform:uppercase;">Academic year</td><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;">{{ $academicYear }}</td></tr>
                <tr><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;font-size:12px;font-weight:bold;text-transform:uppercase;">Semester</td><td style="padding:9px 0;border-bottom:1px solid #e5e7eb;">{{ $semester }}</td></tr>
            </table>

            <h2 style="border-bottom:2px solid #173b68;color:#173b68;font-size:14px;letter-spacing:1px;padding-bottom:8px;text-transform:uppercase;">Academic Summary</h2>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;"><tr>
                <td style="padding:10px 6px 10px 0;width:16%;"><strong style="color:#173b68;font-size:18px;display:block;">{{ $report['performance']['semester_gpa'] ?? 'N/A' }}</strong><small style="color:#6b7280;">Semester GPA</small></td>
                <td style="padding:10px 6px;width:16%;"><strong style="color:#173b68;font-size:18px;display:block;">{{ $report['performance']['cgpa'] ?? 'N/A' }}</strong><small style="color:#6b7280;">CGPA</small></td>
                <td style="padding:10px 6px;width:17%;"><strong style="color:#173b68;font-size:18px;display:block;">{{ $report['performance']['attempted_credits'] }}</strong><small style="color:#6b7280;">Attempted</small></td>
                <td style="padding:10px 6px;width:17%;"><strong style="color:#173b68;font-size:18px;display:block;">{{ $report['performance']['earned_credits'] }}</strong><small style="color:#6b7280;">Earned</small></td>
                <td style="padding:10px 6px;width:17%;"><strong style="color:#173b68;font-size:18px;display:block;">{{ $report['performance']['passed_courses'] }}</strong><small style="color:#6b7280;">Passed</small></td>
                <td style="padding:10px 0 10px 6px;width:17%;"><strong style="color:#173b68;font-size:18px;display:block;">{{ $report['performance']['failed_courses'] }}</strong><small style="color:#6b7280;">Failed</small></td>
            </tr></table>

            <h2 style="border-bottom:2px solid #173b68;color:#173b68;font-size:14px;letter-spacing:1px;padding-bottom:8px;text-transform:uppercase;">Results</h2>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:13px;margin-bottom:24px;"><thead><tr style="background:#173b68;color:#ffffff;text-align:left;"><th style="padding:9px 7px;">Course Code</th><th style="padding:9px 7px;">Course Title</th><th style="padding:9px 7px;">Units</th><th style="padding:9px 7px;">Score</th><th style="padding:9px 7px;">Grade</th><th style="padding:9px 7px;">Point</th></tr></thead><tbody>@forelse($report['results'] as $result)<tr><td style="border-bottom:1px solid #e5e7eb;padding:9px 7px;">{{ $result['code'] }}</td><td style="border-bottom:1px solid #e5e7eb;padding:9px 7px;">{{ $result['name'] }}</td><td style="border-bottom:1px solid #e5e7eb;padding:9px 7px;">{{ $result['credit_units'] }}</td><td style="border-bottom:1px solid #e5e7eb;padding:9px 7px;">{{ $result['score'] ?? 'N/A' }}</td><td style="border-bottom:1px solid #e5e7eb;padding:9px 7px;">{{ $result['grade'] ?? 'N/A' }}</td><td style="border-bottom:1px solid #e5e7eb;padding:9px 7px;">{{ $result['grade_point'] ?? 'N/A' }}</td></tr>@empty<tr><td colspan="6" style="padding:12px 7px;">No published results.</td></tr>@endforelse</tbody></table>

            <h2 style="border-bottom:2px solid #173b68;color:#173b68;font-size:14px;letter-spacing:1px;padding-bottom:8px;text-transform:uppercase;">Payment Summary</h2>
            <p style="margin:8px 0;">Amount due: <strong>{{ money_exact($report['payment']['total_amount_due'], $report['institution']['currency'] ?? 'NGN') }}</strong><br>Amount paid: <strong>{{ money_exact($report['payment']['total_amount_paid'], $report['institution']['currency'] ?? 'NGN') }}</strong><br>Balance: <strong>{{ money_exact($report['payment']['outstanding_balance'], $report['institution']['currency'] ?? 'NGN') }}</strong><br>Payment status: <strong>{{ $report['payment']['status'] }}</strong></p>
            <p><strong>Course registration:</strong> {{ $report['registration']['status'] }}</p>
            <p style="margin-bottom:0;">Yours faithfully,<br><strong>{{ $report['institution']['name'] ?? brand_name() }}</strong></p>
        </div>
        <div style="border-top:1px solid #e5e7eb;color:#6b7280;font-size:12px;padding:16px 32px;">Generated with {{ brand_name() }}</div>
    </div>
</div>
</body>
</html>
