@extends('layouts.app')
@section('title', 'Teaching overview · ' . institution_name())
@php
    $lecturer = auth()->user()->lecturer;
    $firstName = greeting_name(auth()->user()->name);
    $greeting = time_greeting();
    $awaiting = $resultQueue['draft'] + $resultQueue['returned'];
    $hasPublished = ($stats['total_results_published'] ?? 0) > 0;
@endphp
@section('content')
<div class="space-y-8">
    <section class="university-hero motion-enter" aria-labelledby="welcome">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-300">{{ $term ? $term->name . ' · ' . $term->session?->name : 'Teaching workspace' }}</p>
        <h1 id="welcome" class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ $greeting }}, {{ $firstName }}.</h1>
        <p class="mt-2 max-w-2xl text-white/70">{{ $lecturer?->employee_id ?? 'Lecturer' }} · {{ $lecturer?->department?->name ?? 'Department not assigned' }}</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('lecturer.registers') }}" class="btn bg-white text-ink hover:bg-paper"><x-icon name="clipboard-check" class="h-4 w-4" /> Take attendance</a>
            <a href="{{ route('lecturer.courses') }}" class="btn border border-white/20 text-white hover:bg-white/10"><x-icon name="notebook-pen" class="h-4 w-4" /> Enter results</a>
            <a href="{{ route('lecturer.timetable') }}" class="btn border border-white/20 text-white hover:bg-white/10">Timetable</a>
        </div>
    </section>

    @if($resultQueue['returned'] > 0)
        <section class="notice-card flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="returned-h">
            <div><h2 id="returned-h" class="font-semibold">{{ $resultQueue['returned'] }} {{ \Illuminate\Support\Str::plural('result', $resultQueue['returned']) }} returned for changes</h2><p class="text-sm text-ink-muted">A reviewer sent these back. Open the gradebook for the course to see the reason and resubmit.</p></div>
            <a href="{{ route('lecturer.courses') }}" class="btn-primary shrink-0">Open gradebooks</a>
        </section>
    @endif

    <section aria-label="Key figures" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4 motion-stagger">
        <x-stat label="Courses" :value="number_format($stats['total_courses'])" icon="book-open" :hint="$myCourses->count() ? $myCourses->count() . ' active this term' : 'None assigned yet'" />
        <x-stat label="Students" :value="number_format($stats['total_students'])" icon="users" hint="Registered across your courses" />
        <x-stat label="Results to finish" :value="number_format($awaiting)" icon="notebook-pen" tone="accent" :hint="$resultQueue['submitted'] ? $resultQueue['submitted'] . ' awaiting institution approval' : ($requiresApproval ? 'Submitted results need approval' : 'Drafts publish directly')" />
        <x-stat label="Pass rate" :value="$hasPublished ? number_format($stats['average_pass_rate'], 1) . '%' : '—'" icon="trending-up" :hint="$hasPublished ? number_format($stats['total_results_published']) . ' published results' : 'Appears once results are published'" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_.65fr]">
        <section class="card" aria-labelledby="courses-h">
            <div class="card-header"><h2 id="courses-h" class="card-title">My courses</h2><a href="{{ route('lecturer.courses') }}" class="link text-sm">All courses</a></div>
            @if($myCourses->isEmpty())
                <div class="card-body"><x-empty title="No courses assigned to you yet" icon="book-open">Your institution's administrator assigns courses. They will appear here with their class lists.</x-empty></div>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach($myCourses as $course)
                        <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0"><p class="truncate font-medium text-ink">{{ $course->name }}</p><p class="text-xs text-ink-muted">{{ $course->code }} · {{ $course->credits }} units · {{ $course->enrollments_count }} {{ \Illuminate\Support\Str::plural('student', $course->enrollments_count) }}</p></div>
                            <div class="flex shrink-0 flex-wrap gap-2">
                                <a href="{{ route('lecturer.gradebook', $course) }}" class="btn-secondary btn-sm"><x-icon name="notebook-pen" class="h-4 w-4" /> Gradebook</a>
                                <a href="{{ route('lecturer.courses.students', $course) }}" class="btn-ghost btn-sm">Class list</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <section class="card" aria-labelledby="today-h">
            <div class="card-header"><h2 id="today-h" class="card-title">Today · {{ now()->format('l') }}</h2><a href="{{ route('lecturer.timetable') }}" class="link text-sm">Week</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($todayClasses as $class)
                    <li class="flex gap-4 px-5 py-3 text-sm"><span class="w-24 shrink-0 tabular-nums text-ink-muted">{{ substr($class->start_time, 0, 5) }}–{{ substr($class->end_time, 0, 5) }}</span><span><span class="font-medium text-ink">{{ $class->course?->code }}</span> · {{ $class->venue ?: 'Venue to be confirmed' }}</span></li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No classes on your timetable today.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card" aria-labelledby="att-h">
            <div class="card-header"><h2 id="att-h" class="card-title">Recent attendance</h2><a href="{{ route('lecturer.registers') }}" class="link text-sm">Registers</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($recentAttendance->take(6) as $record)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="min-w-0"><span class="block truncate font-medium text-ink">{{ $record->student?->user?->name }}</span><span class="block truncate text-xs text-ink-muted">{{ $record->course?->code }} · {{ $record->date?->format('j M') }}</span></span>
                        <x-status-badge :status="$record->status" />
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No attendance recorded yet. Open a register from a class to start.</li>
                @endforelse
            </ul>
        </section>
        <section class="card" aria-labelledby="res-h">
            <div class="card-header"><h2 id="res-h" class="card-title">Recently published results</h2><a href="{{ route('lecturer.messages') }}" class="link text-sm">Messages @if($unreadMessages)<span class="badge-accent ml-1">{{ $unreadMessages }}</span>@endif</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($recentResults->take(6) as $result)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="min-w-0"><span class="block truncate font-medium text-ink">{{ $result->student?->user?->name }}</span><span class="block truncate text-xs text-ink-muted">{{ $result->course?->code }} · {{ $result->total_score !== null ? rtrim(rtrim(number_format((float) $result->total_score, 2), '0'), '.') . '%' : 'No score' }}</span></span>
                        <span class="font-display text-lg font-semibold">{{ $result->grade ?? '—' }}</span>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No published results yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
