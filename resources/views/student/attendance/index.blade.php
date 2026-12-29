@extends('layouts.app')
@section('title', 'Attendance · ' . institution_name())
@php $filtered = $selectedCourse || $selectedMonth; @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Learning" title="Attendance records" :subtitle="'Every mark your lecturers have recorded for your ' . $academicYear . ' courses.'">
        <a href="{{ route('student.attendance.summary') }}" class="btn-secondary"><x-icon name="chart-column" class="h-4 w-4" /> Per-course summary</a>
    </x-page-header>

    <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Attendance rate" :value="$stats['rate'] . '%'" icon="clipboard-check" />
        <x-stat label="Classes recorded" :value="number_format($stats['total'])" icon="calendar" />
        <x-stat label="Present" :value="number_format($stats['present'])" icon="circle-check" />
        <x-stat label="Absent" :value="number_format($stats['absent'])" icon="circle-x" tone="accent" />
    </section>

    <form method="GET" action="{{ route('student.attendance') }}" class="grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-end" aria-label="Filter attendance">
        <div><label for="attendance-course" class="form-label">Course</label><select id="attendance-course" name="course" class="form-input"><option value="">All my courses</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected($selectedCourse === $course->id)>{{ $course->code }} · {{ $course->name }}</option>@endforeach</select></div>
        <div><label for="attendance-month" class="form-label">Month</label><select id="attendance-month" name="month" class="form-input"><option value="">All months</option>@foreach(range(1, 12) as $month)<option value="{{ $month }}" @selected($selectedMonth === $month)>{{ date('F', mktime(0, 0, 0, $month, 1)) }}</option>@endforeach</select></div>
        <div class="flex gap-2"><button type="submit" class="btn-secondary">Show</button>@if($filtered)<a href="{{ route('student.attendance') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($attendance->isEmpty())
        <x-empty title="No attendance recorded{{ $filtered ? ' for this selection' : ' yet' }}" icon="clipboard-check">Marks appear here as soon as a lecturer saves a register.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Attendance records</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Course</th><th scope="col">Status</th><th scope="col">Note</th></tr></thead>
                <tbody>
                    @foreach($attendance as $record)
                        <tr>
                            <td class="whitespace-nowrap">{{ $record->date->format('D j M Y') }}</td>
                            <td><span class="font-mono text-xs text-ink-muted">{{ $record->course?->code }}</span> {{ $record->course?->name }}</td>
                            <td><x-status-badge :status="$record->status" /></td>
                            <td class="text-ink-muted">{{ $record->remarks ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $attendance->links() }}
    @endif
</div>
@endsection
