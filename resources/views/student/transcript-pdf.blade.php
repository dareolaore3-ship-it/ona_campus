<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Statement of result</title>
<style>
 body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11px;color:#0B1630;margin:24px}
 h1{font-size:18px;margin:0}.muted{color:#4A5872}.bar{border-top:3px solid #2149D8;margin:10px 0 14px}
 table{width:100%;border-collapse:collapse;margin-bottom:14px}th,td{padding:5px 6px;border-bottom:1px solid #DFE5EE;text-align:left}th{font-size:9px;text-transform:uppercase;color:#4A5872}
 .r{text-align:right}.term{background:#F6F4EE;font-weight:bold;padding:6px}
</style></head><body>
<h1>{{ $student->university->name }}</h1>
<p class="muted">Statement of result (unofficial) · generated {{ $generatedAt->format('j F Y H:i') }}</p>
<div class="bar"></div>
<table><tr><td><b>Name</b><br>{{ $student->user->name }}</td><td><b>Student number</b><br>{{ $student->student_id }}</td><td><b>Programme</b><br>{{ $student->programme?->name ?? $student->department?->name }}</td><td class="r"><b>CGPA</b><br>{{ $cgpa !== null ? number_format($cgpa, 2) : '—' }}@if($scale) / {{ number_format($scale->max_point, 1) }}@endif</td></tr></table>
@foreach($terms as $t)
<div class="term">{{ $t['academic_year'] }} · Term {{ $t['semester'] }} — GPA {{ number_format($t['gpa'] ?? 0, 2) }} · CGPA {{ number_format($t['cgpa'] ?? 0, 2) }}</div>
<table><thead><tr><th>Code</th><th>Course</th><th class="r">Units</th><th class="r">Score</th><th>Grade</th><th class="r">Points</th></tr></thead><tbody>
@foreach($t['results'] as $r)<tr><td>{{ $r->course?->code }}</td><td>{{ $r->course?->name }}</td><td class="r">{{ $r->credit_hours }}</td><td class="r">{{ $r->total_score }}</td><td>{{ $r->grade }}</td><td class="r">{{ number_format((float) $r->grade_points, 2) }}</td></tr>@endforeach
</tbody></table>
@endforeach
<p class="muted">Standing: {{ $classification }} · Units passed {{ $unitsPassed }} of {{ $totalUnits }}. This document is not an official transcript.</p>
</body></html>
