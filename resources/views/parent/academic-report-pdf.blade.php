<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Academic Report · {{ $report['institution']['name'] ?? brand_name() }}</title>
    <style>
        @page { margin: 36px 42px; }
        body { color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.45; }
        .header { border-bottom: 3px solid #173b68; padding-bottom: 14px; }
        .brand { color: #173b68; font-size: 11px; font-weight: bold; letter-spacing: 2px; }
        .university { color: #4b5563; font-size: 10px; margin-top: 3px; }
        .title { color: #173b68; font-size: 18px; font-weight: bold; letter-spacing: 1px; margin: 18px 0 0; text-transform: uppercase; }
        .section { border-top: 1px solid #dbe2ea; margin-top: 18px; padding-top: 12px; }
        .heading { color: #173b68; font-size: 10px; font-weight: bold; letter-spacing: 1px; margin: 0 0 8px; text-transform: uppercase; }
        .info { border-collapse: collapse; width: 100%; }
        .info td { border-bottom: 1px solid #e5e7eb; padding: 6px 7px; width: 50%; }
        .label { color: #6b7280; font-size: 8px; font-weight: bold; text-transform: uppercase; }
        table.report { border-collapse: collapse; width: 100%; }
        .report th { background: #173b68; color: #fff; font-size: 8px; padding: 7px 5px; text-align: left; text-transform: uppercase; }
        .report td { border-bottom: 1px solid #e5e7eb; padding: 6px 5px; }
        .center { text-align: center !important; }
        .metrics { border-collapse: collapse; width: 100%; }
        .metrics td { border: 1px solid #e5e7eb; padding: 8px; width: 33.33%; }
        .metric-value { color: #173b68; display: block; font-size: 14px; font-weight: bold; margin-top: 2px; }
        .financial td { border-bottom: 1px solid #e5e7eb; padding: 6px 0; }
        .status { font-weight: bold; }
        .footer { border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 8px; margin-top: 22px; padding-top: 9px; }
    </style>
</head>
<body>
    <div class="header"><div class="brand">{{ $report['institution']['code'] ?? brand_name() }}</div><div class="university">{{ $report['institution']['name'] ?? brand_name() }}</div><div class="title">Academic Report</div></div>

    <div class="section"><div class="heading">Student Information</div><table class="info"><tr><td><span class="label">Student Name</span><br>{{ $report['student']['name'] }}</td><td><span class="label">Student ID</span><br>{{ $report['student']['student_id'] }}</td></tr><tr><td><span class="label">Academic Year</span><br>{{ $report['academic_period']['academic_year'] }}</td><td><span class="label">Semester</span><br>{{ $report['academic_period']['semester'] }}</td></tr><tr><td><span class="label">Department</span><br>{{ $report['student']['department'] ?? 'N/A' }}</td><td><span class="label">Level / Year</span><br>{{ $report['student']['year'] ?? 'N/A' }}</td></tr></table></div>

    <div class="section"><div class="heading">Course Registration and Results</div><table class="report"><thead><tr><th class="center">S/N</th><th>Course Code</th><th>Course Title</th><th class="center">Units</th><th class="center">Score</th><th class="center">Grade</th><th class="center">Grade Point</th></tr></thead><tbody>@forelse($report['results'] as $index => $result)<tr><td class="center">{{ $index + 1 }}</td><td>{{ $result['code'] }}</td><td>{{ $result['name'] }}</td><td class="center">{{ $result['credit_units'] }}</td><td class="center">{{ $result['score'] ?? 'N/A' }}</td><td class="center">{{ $result['grade'] ?? 'N/A' }}</td><td class="center">{{ $result['grade_point'] ?? 'N/A' }}</td></tr>@empty<tr><td colspan="7">No published results.</td></tr>@endforelse</tbody></table><p>Total registered credits: <strong>{{ $report['registration']['total_registered_credits'] }}</strong></p></div>

    <div class="section"><div class="heading">Academic Performance</div><table class="metrics"><tr><td><span class="label">Semester GPA</span><span class="metric-value">{{ $report['performance']['semester_gpa'] ?? 'N/A' }}</span></td><td><span class="label">CGPA</span><span class="metric-value">{{ $report['performance']['cgpa'] ?? 'N/A' }}</span></td><td><span class="label">Attempted Credits</span><span class="metric-value">{{ $report['performance']['attempted_credits'] }}</span></td></tr><tr><td><span class="label">Earned Credits</span><span class="metric-value">{{ $report['performance']['earned_credits'] }}</span></td><td><span class="label">Passed Courses</span><span class="metric-value">{{ $report['performance']['passed_courses'] }}</span></td><td><span class="label">Failed Courses</span><span class="metric-value">{{ $report['performance']['failed_courses'] }}</span></td></tr></table></div>

    <div class="section"><div class="heading">Payment Status</div><table class="financial"><tr><td>Amount Due</td><td class="status">{{ money_exact($report['payment']['total_amount_due'], $report['institution']['currency'] ?? 'NGN') }}</td></tr><tr><td>Amount Paid</td><td class="status">{{ money_exact($report['payment']['total_amount_paid'], $report['institution']['currency'] ?? 'NGN') }}</td></tr><tr><td>Balance</td><td class="status">{{ money_exact($report['payment']['outstanding_balance'], $report['institution']['currency'] ?? 'NGN') }}</td></tr><tr><td>Payment Status</td><td class="status">{{ $report['payment']['status'] }}</td></tr></table></div>

    <div class="section"><div class="heading">Registration Status</div><p>Course Registration: <strong>{{ $report['registration']['status'] }}</strong></p></div>
    <div class="footer">Generated with {{ brand_name() }}</div>
</body>
</html>
