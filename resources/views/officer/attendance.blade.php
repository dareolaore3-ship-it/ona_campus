@extends('layouts.app')
@section('title', 'Low attendance · ' . institution_name())
@section('content')
<div class="space-y-6">
<x-page-header eyebrow="Head of department" title="Low attendance" :subtitle="$scopeLabel . ' · students below ' . $threshold . '% in your department\'s courses, ' . $year . ' semester ' . $semester . '.'" />
@if($rows->isEmpty())
    <x-empty title="No one is below the threshold" icon="clipboard-check">Students appear here once registers show attendance under {{ $threshold }}%.</x-empty>
@else
<div class="table-wrap"><table class="data-table"><caption class="sr-only">Students below the attendance threshold</caption><thead><tr><th scope="col">Student</th><th scope="col">Course</th><th scope="col" class="num">Attendance</th><th scope="col" class="num">Absent</th></tr></thead><tbody>
@foreach($rows as $r)
    <tr><td><span class="font-medium text-ink">{{ $r['student']->user?->name }}</span><span class="block font-mono text-xs text-ink-muted">{{ $r['student']->student_id }}</span></td><td>{{ $r['course']->code }} {{ $r['course']->name }}</td><td class="num"><span class="badge-danger">{{ $r['summary']['percentage'] }}%</span></td><td class="num">{{ $r['summary']['absent'] }}</td></tr>
@endforeach
</tbody></table></div>
<section class="card" aria-labelledby="warn-h"><div class="card-header"><h2 id="warn-h" class="card-title">Send warnings</h2><span class="text-xs text-ink-muted">Each student is warned once per course and term; consenting guardians are told if your institution allows it.</span></div>
<div class="card-body flex flex-wrap gap-2">
@foreach($rows->pluck('course')->unique('id') as $course)
    <form method="POST" action="{{ route('hod.attendance.alert', [$course, 'academic_year' => $year, 'semester' => $semester]) }}">@csrf<button class="btn-secondary btn-sm"><x-icon name="send" class="h-4 w-4" /> Warn {{ $course->code }} students</button></form>
@endforeach
</div></section>
@endif
</div>
@endsection
