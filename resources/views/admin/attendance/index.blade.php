@extends('layouts.app')
@section('title', 'Attendance overview · ' . institution_name())
@php
    $total = array_sum($stats);
    $rate = $total ? round((($stats['present'] + $stats['late']) / $total) * 100) : null;
    $day = request('date') ? \Illuminate\Support\Carbon::parse(request('date')) : today();
    $filtered = collect(request()->only(['date', 'course', 'status']))->filter()->isNotEmpty();
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Academics" title="Attendance overview" :subtitle="'Marks recorded on ' . $day->format('l j F Y') . ($rate !== null ? ' · ' . $rate . '% attended' : '')" />

    <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[.8fr_1.4fr_.8fr_auto] lg:items-end" role="search" aria-label="Filter attendance">
        <div><label for="date" class="form-label">Date</label><input id="date" type="date" name="date" value="{{ request('date', today()->toDateString()) }}" class="form-input"></div>
        <div><label for="course" class="form-label">Course</label><select id="course" name="course" class="form-input"><option value="">All courses</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected(request('course') == $course->id)>{{ $course->code }} · {{ $course->name }}</option>@endforeach</select></div>
        <div><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-input"><option value="">Any</option>@foreach(['present', 'absent', 'late', 'excused'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="flex gap-2"><button class="btn-secondary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Show</button>@if($filtered)<a href="{{ route('universityadmin.attendance') }}" class="btn-ghost">Today</a>@endif</div>
    </form>

    <section aria-label="Totals" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Present" :value="number_format($stats['present'])" icon="circle-check" />
        <x-stat label="Late" :value="number_format($stats['late'])" icon="clock" />
        <x-stat label="Absent" :value="number_format($stats['absent'])" icon="circle-x" tone="accent" />
        <x-stat label="Excused" :value="number_format($stats['excused'])" icon="file-check" />
    </section>

    @if($attendance->isEmpty())
        <x-empty title="No attendance marked for this selection" icon="clipboard-check">Lecturers mark attendance from their class registers; marks appear here as soon as they are saved. Pick another date to look back.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Attendance records</caption>
                <thead><tr><th scope="col">Student</th><th scope="col">Course</th><th scope="col">Date</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach($attendance as $record)
                        <tr>
                            <td><span class="font-medium text-ink">{{ $record->student?->user?->name }}</span><span class="block font-mono text-xs text-ink-muted">{{ $record->student?->student_id }}</span></td>
                            <td><span class="font-mono text-xs">{{ $record->course?->code }}</span> {{ $record->course?->name }}</td>
                            <td class="whitespace-nowrap">{{ $record->date->format('j M Y') }}</td>
                            <td><x-status-badge :status="$record->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $attendance->links() }}
    @endif
</div>
@endsection
