@extends('layouts.app')
@section('title', (auth()->user()->role?->name ?? 'Officer') . ' overview · ' . institution_name())
@php
    $slug = auth()->user()->role?->slug;
    $prefix = str_replace('-', '.', (string) $slug);
    $roleName = auth()->user()->role?->name ?? 'Officer';
    $firstName = greeting_name(auth()->user()->name);
    $greeting = time_greeting();
    $scope = ($scopeName ?? null) ?: ($department ? 'Department of ' . $department->name : 'University-wide scope');
@endphp
@section('content')
<div class="space-y-8">
    <section class="university-hero motion-enter" aria-labelledby="welcome">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-300">{{ $roleName }}{{ $term ? ' · ' . $term->name . ' · ' . $term->session?->name : '' }}</p>
        <h1 id="welcome" class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ $greeting }}, {{ $firstName }}.</h1>
        <p class="mt-2 max-w-2xl text-white/70">{{ $scope }} · {{ institution_name() }}</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route($prefix . '.students') }}" class="btn bg-white text-ink hover:bg-paper"><x-icon name="graduation-cap" class="h-4 w-4" /> Students</a>
            <a href="{{ route($prefix . '.courses') }}" class="btn border border-white/20 text-white hover:bg-white/10">Courses</a>
            <a href="{{ route($prefix . '.lecturers') }}" class="btn border border-white/20 text-white hover:bg-white/10">Lecturers</a>
        </div>
    </section>

    @if($unassignedCourses > 0)
        <section class="notice-card" aria-labelledby="unassigned-h">
            <h2 id="unassigned-h" class="font-semibold">{{ $unassignedCourses }} active {{ \Illuminate\Support\Str::plural('course', $unassignedCourses) }} without a lecturer</h2>
            <p class="text-sm text-ink-muted">Students can register, but attendance and results cannot be recorded until the institution administrator allocates a lecturer.</p>
        </section>
    @endif

    <section aria-label="Key figures" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 motion-stagger">
        <x-stat label="Students" :value="number_format($stats['students'])" icon="graduation-cap" :hint="$scope" />
        <x-stat label="Lecturers" :value="number_format($stats['lecturers'])" icon="users" :hint="$scope" />
        <x-stat label="Courses" :value="number_format($stats['courses'])" icon="book-open" tone="accent" :hint="$scope" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.3fr_.7fr]">
        <section class="card" aria-labelledby="courses-h">
            <div class="card-header"><h2 id="courses-h" class="card-title">Active courses</h2><a href="{{ route($prefix . '.courses') }}" class="link text-sm">All courses</a></div>
            @if($courses->isEmpty())
                <div class="card-body"><x-empty title="No active courses in this scope" icon="book-open">Courses created by the institution administrator appear here.</x-empty></div>
            @else
                <div class="overflow-x-auto"><table class="data-table">
                    <thead><tr><th scope="col">Course</th><th scope="col">Lecturer</th><th scope="col" class="num">Registered</th></tr></thead>
                    <tbody>@foreach($courses as $course)<tr><td><span class="font-medium text-ink">{{ $course->code }}</span> <span class="text-ink-muted">{{ $course->name }}</span></td><td>{{ $course->lecturer?->user?->name ?? 'Not allocated' }}</td><td class="num">{{ $course->enrollments_count }}</td></tr>@endforeach</tbody>
                </table></div>
            @endif
        </section>
        <section class="card" aria-labelledby="students-h">
            <div class="card-header"><h2 id="students-h" class="card-title">Newest students</h2><a href="{{ route($prefix . '.students') }}" class="link text-sm">All students</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($recentStudents as $student)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm"><span class="min-w-0"><span class="block truncate font-medium text-ink">{{ $student->user?->name }}</span><span class="block text-xs text-ink-muted">{{ $student->student_id }} · Level {{ $student->year }}</span></span><x-status-badge :status="$student->enrollment_status" /></li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No students in this scope yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
