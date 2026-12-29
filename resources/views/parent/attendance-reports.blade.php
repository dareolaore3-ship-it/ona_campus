@extends('layouts.app')
@section('title', 'Attendance · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="My children" title="Attendance" subtitle="Class-by-class attendance recorded by lecturers. Excused absences do not count against the rate." />

    @if($children->isEmpty())
        <x-empty title="No approved children are linked to this account." icon="users"><a href="{{ route('parent.connect-child') }}" class="link">Connect a child</a> using their student number; they approve the request from their own account.</x-empty>
    @else
        <form method="GET" class="flex flex-wrap items-end gap-3" aria-label="Choose child">
            <div class="min-w-[16rem]"><label for="student_id" class="form-label">Child</label><select id="student_id" name="student_id" class="form-input" onchange="this.form.submit()"><option value="">Choose a child…</option>@foreach($children as $child)<option value="{{ $child->id }}" @selected(request('student_id') == $child->id)>{{ $child->user?->name }} · {{ $child->student_id }}</option>@endforeach</select></div>
            <noscript><button class="btn-secondary">Show</button></noscript>
        </form>

        @if($student)
            <section aria-label="Summary for {{ $student->user?->name }}" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <x-stat label="Attendance rate" :value="$attendanceStats['rate'] . '%'" icon="clipboard-check" />
                <x-stat label="Classes recorded" :value="number_format($attendanceStats['total'])" icon="calendar" />
                <x-stat label="Present" :value="number_format($attendanceStats['present'])" icon="circle-check" />
                <x-stat label="Absent" :value="number_format($attendanceStats['absent'])" icon="circle-x" tone="accent" />
            </section>

            @if($attendance->isEmpty())
                <x-empty title="No attendance records are available for this child." icon="clipboard-check" />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <caption class="sr-only">Attendance for {{ $student->user?->name }}</caption>
                        <thead><tr><th scope="col">Date</th><th scope="col">Course</th><th scope="col">Lecturer</th><th scope="col">Status</th><th scope="col">Note</th></tr></thead>
                        <tbody>
                            @foreach($attendance as $record)
                                <tr><td class="whitespace-nowrap">{{ $record->date?->format('D j M Y') ?? '—' }}</td><td><span class="font-mono text-xs text-ink-muted">{{ $record->course?->code }}</span> {{ $record->course?->name }}</td><td>{{ $record->lecturer?->user?->name ?? '—' }}</td><td><x-status-badge :status="$record->status" /></td><td class="text-ink-muted">{{ $record->remarks ?: '—' }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $attendance->links() }}
            @endif
        @else
            <x-empty title="Choose a child to see their attendance" icon="clipboard-check" />
        @endif
    @endif
</div>
@endsection
