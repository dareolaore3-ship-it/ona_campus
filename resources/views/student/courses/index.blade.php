@extends('layouts.app')
@section('title', 'Course registration · ' . institution_name())
@section('content')
<x-page-header eyebrow="Registration" title="Course registration" subtitle="Register for this term's courses in {{ $academicYear }}. Prerequisites, the credit limit and the registration window are checked when you register.">
    <a href="{{ route('student.timetable') }}" class="btn-secondary"><x-icon name="calendar-range" class="h-4 w-4" /> Timetable</a>
</x-page-header>

<div class="mb-8 grid gap-4 sm:grid-cols-3">
    <div class="metric"><span class="metric-value">{{ $unitsRegistered }}<span class="text-base text-ink-muted"> / {{ $maxUnits ?: '—' }}</span></span><span class="metric-label">Credit units registered (including pending)</span></div>
    <div class="metric"><span class="metric-value">{{ $enrollments->total() }}</span><span class="metric-label">Courses confirmed</span></div>
    <div class="metric"><span class="metric-value">{{ $pending->count() }}</span><span class="metric-label">Awaiting approval</span></div>
</div>

<div class="grid gap-8 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    <section aria-labelledby="available-title">
        <h2 id="available-title" class="section-title mb-3">Open for registration</h2>
        @if($availableCourses->isEmpty())
            <x-empty title="Nothing left to register" icon="book-check">You have registered every course open to you this term, or registration has not opened yet.</x-empty>
        @else
            <ul class="card divide-y divide-line" role="list">
                @foreach($availableCourses as $course)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $course->code }} <span class="font-normal text-ink-soft">{{ $course->name }}</span></p>
                            <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-ink-muted">
                                <span>{{ $course->credits }} units</span><span>{{ ucfirst($course->type) }}</span><span>{{ $course->department?->name }}</span>
                                @if(in_array($course->id, $carryOvers))<span class="badge-warning">Carry-over</span>@endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('student.courses.enroll') }}" class="shrink-0">@csrf
                            <input type="hidden" name="course_id" value="{{ $course->id }}">
                            <button type="submit" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" /> Register<span class="sr-only"> for {{ $course->code }}</span></button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        @if($pending->isNotEmpty())
            <h2 class="section-title mb-3 mt-8">Awaiting approval</h2>
            <ul class="card divide-y divide-line" role="list">
                @foreach($pending as $enrollment)
                    <li class="list-row"><span><span class="font-semibold text-ink">{{ $enrollment->course->code }}</span> <span class="text-ink-soft">{{ $enrollment->course->name }}</span></span><span class="badge-warning">Pending</span></li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="registered-title">
        <h2 id="registered-title" class="section-title mb-3">Registered courses</h2>
        @if($enrollments->isEmpty())
            <x-empty title="No registered courses yet" icon="book-open">Courses you register for appear here once confirmed.</x-empty>
        @else
            <ul class="card divide-y divide-line" role="list">
                @foreach($enrollments as $enrollment)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $enrollment->course->code }} <span class="font-normal text-ink-soft">{{ $enrollment->course->name }}</span></p>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ $enrollment->course->credits }} units · {{ $enrollment->course->lecturer?->user?->name ?? 'Lecturer to be assigned' }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ route('student.coursework', $enrollment->course) }}" class="btn-ghost btn-sm">Materials</a>
                            <form method="POST" action="{{ route('student.enrollments.drop', $enrollment) }}" onsubmit="return confirm('Drop {{ $enrollment->course->code }}?')">@csrf
                                <button type="submit" class="btn-ghost btn-sm text-danger-700">Drop<span class="sr-only"> {{ $enrollment->course->code }}</span></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $enrollments->links() }}</div>
        @endif
    </section>
</div>
@endsection
