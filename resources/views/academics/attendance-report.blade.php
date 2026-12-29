@extends('layouts.app')
@section('title', 'Attendance report')
@php($breadcrumbs = ['Attendance' => null])
@section('content')
<x-page-header eyebrow="Academics" title="Attendance oversight" :subtitle="'Per-course attendance from lecturers\' registers. Students below ' . $threshold . '% are highlighted.'">
    @if($course)<a href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" /> Export CSV</a>@endif
    <a href="{{ route('universityadmin.attendance') }}" class="btn-ghost">Daily records</a>
</x-page-header>
<form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-4">
    <div class="sm:col-span-2"><label class="form-label" for="course">Course</label><select id="course" name="course" class="form-input">@foreach($courses as $c)<option value="{{ $c->id }}" @selected($course?->id === $c->id)>{{ $c->code }} {{ $c->name }}</option>@endforeach</select></div>
    <div><label class="form-label" for="ay">Session</label><input id="ay" name="academic_year" value="{{ $year }}" class="form-input" pattern="\d{4}-\d{4}"></div>
    <div class="flex items-end gap-2"><div class="flex-1"><label class="form-label" for="sem">Term</label><select id="sem" name="semester" class="form-input">@foreach(['1','2','3'] as $s)<option @selected($semester === $s)>{{ $s }}</option>@endforeach</select></div><button class="btn-primary">Show</button></div>
</form>
@if(! $course)
    <x-empty title="No courses yet" icon="book-open" />
@else
<div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Student</th><th class="num">Present</th><th class="num">Late</th><th class="num">Absent</th><th class="num">Excused</th><th class="num">Attendance</th></tr></thead><tbody>
        @forelse($rows as $row)
            @php($pct = $row['summary']['percentage'])
            <tr @class(['bg-danger-50/50' => $pct !== null && $pct < $threshold])>
                <td><a href="{{ route('registry.students.show', $row['student']) }}" class="font-medium text-ink hover:underline">{{ $row['student']->user->name }}</a><span class="block text-xs">{{ $row['student']->student_id }}</span></td>
                <td class="num">{{ $row['summary']['present'] }}</td><td class="num">{{ $row['summary']['late'] }}</td><td class="num">{{ $row['summary']['absent'] }}</td><td class="num">{{ $row['summary']['excused'] }}</td>
                <td class="num font-semibold {{ $pct !== null && $pct < $threshold ? 'text-danger-700' : 'text-ink' }}">{{ $pct !== null ? $pct . '%' : '—' }}@if($pct !== null && $pct < $threshold)<span class="badge-danger ml-2">Below {{ rtrim(rtrim(number_format($threshold, 1), '0'), '.') }}%</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-ink-muted">No registered students for this term.</td></tr>
        @endforelse
    </tbody></table></div>
    <section class="card">
        <div class="card-header"><h2 class="card-title">Registers taken</h2><span class="badge-secondary">{{ $sessions->count() }}</span></div>
        <ul class="max-h-[28rem] divide-y divide-line overflow-y-auto" role="list">
            @forelse($sessions as $s)
                <li><a href="{{ route('universityadmin.attendance.session', $s) }}" class="flex items-center justify-between px-5 py-3 text-sm hover:bg-paper"><span>{{ $s->date->format('D j M') }}@if($s->topic)<span class="block text-xs text-ink-muted">{{ \Illuminate\Support\Str::limit($s->topic, 32) }}</span>@endif</span><span class="text-xs text-ink-muted">{{ $s->present_count }} attended</span></a></li>
            @empty
                <li class="px-5 py-4 text-sm text-ink-muted">No registers yet this term.</li>
            @endforelse
        </ul>
    </section>
</div>
@endif
@endsection
