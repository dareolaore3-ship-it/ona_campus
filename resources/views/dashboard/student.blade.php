@extends('layouts.app')
@section('title', 'Student overview · ' . institution_name())
@php
    $student = auth()->user()->student;
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $attendancePct = $attendanceSummary['percentage'] ?? ($attendanceStats['total'] ?? 0 ? $stats['attendance_rate'] : null);
    $threshold = (float) (current_institution()?->setting('attendance_threshold') ?? 75);
    $balance = $hasInvoices ? $invoiceBalance : ($paymentSummary['total_due'] ?? 0) - ($paymentSummary['total_paid'] ?? 0);
    $currency = current_institution()?->setting('currency') ?? 'NGN';
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
@endphp
@section('content')
<div class="space-y-8">
    <section class="university-hero motion-enter" aria-labelledby="welcome">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-300">{{ $term ? $term->name . ' · ' . $term->session?->name : 'Student portal' }}</p>
        <h1 id="welcome" class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ $greeting }}, {{ $firstName }}.</h1>
        <p class="mt-2 max-w-2xl text-white/70">{{ $student?->student_id }} · {{ $student?->programme?->name ?? $student?->department?->name ?? 'Department not assigned' }} · Level {{ $student?->year }}</p>
        <div class="mt-6 flex flex-wrap gap-3">
            @if($registrationOpen)
                <a href="{{ route('student.courses') }}" class="btn bg-white text-ink hover:bg-paper"><x-icon name="list-checks" class="h-4 w-4" /> Course registration is open</a>
            @endif
            <a href="{{ route('student.results') }}" class="btn border border-white/20 text-white hover:bg-white/10">My results</a>
            <a href="{{ route('student.timetable') }}" class="btn border border-white/20 text-white hover:bg-white/10">Timetable</a>
        </div>
    </section>

    @if($pendingParentLinks->isNotEmpty())
        <section class="notice-card flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="parent-request-title">
            <div>
                <h2 id="parent-request-title" class="font-semibold">{{ $pendingParentLinks->count() > 1 ? 'Parent connection requests' : 'Parent connection request' }}</h2>
                <p class="text-sm text-ink-muted">{{ $pendingParentLinks->pluck('parent.user.name')->filter()->join(', ', ' and ') }} {{ $pendingParentLinks->count() > 1 ? 'have' : 'has' }} asked to follow your progress. Nothing is shared until you approve, and you can withdraw access at any time.</p>
            </div>
            <a href="{{ route('student.parent-requests') }}" class="btn-primary shrink-0">{{ $pendingParentLinks->count() > 1 ? 'Review requests' : 'Review request' }}</a>
        </section>
    @endif

    <section aria-label="Key figures" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 motion-stagger">
        <x-stat label="CGPA" :value="$cgpa !== null ? number_format($cgpa, 2) : '—'" icon="award" :hint="$cgpa !== null ? 'GPA this term ' . number_format($stats['current_gpa'] ?? 0, 2) . ($scale ? ' · ' . number_format($scale->max_point, 1) . ' scale' : '') : 'Appears when results are published'" />
        <x-stat label="Attendance" :value="$attendancePct !== null ? $attendancePct . '%' : '—'" icon="clipboard-check" :hint="$attendancePct !== null && $attendancePct < $threshold ? 'Below the required ' . $threshold . '%' : 'Required: ' . $threshold . '%'" />
        <x-stat label="Registered courses" :value="$currentEnrollments->count()" icon="book-open" :hint="$pendingRegistrations ? $pendingRegistrations . ' awaiting approval' : $stats['total_credits'] . ' credit units recorded'" />
        <x-stat label="Fees outstanding" :value="$currency . ' ' . number_format(max(0, $balance), 2)" icon="wallet" tone="accent" :hint="$balance > 0 ? 'See fees & payments' : 'Nothing outstanding'" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_.65fr]">
        <section class="card" aria-labelledby="courses-h">
            <div class="card-header"><h2 id="courses-h" class="card-title">This term's courses</h2><a href="{{ route('student.courses') }}" class="link text-sm">Manage</a></div>
            @if($currentEnrollments->isEmpty())
                <div class="card-body"><x-empty title="You are not enrolled in any courses yet" icon="book-open">@if($registrationOpen)<a class="link" href="{{ route('student.courses') }}">Register for your courses</a> while registration is open.@else Registration opens when your institution announces it.@endif</x-empty></div>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach($currentEnrollments as $enrollment)
                        <li class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <div class="min-w-0"><p class="truncate font-medium text-ink">{{ $enrollment->course?->name }}</p><p class="text-xs text-ink-muted">{{ $enrollment->course?->code }} · {{ $enrollment->course?->credits }} units · {{ $enrollment->course?->isCompulsory() ? 'Compulsory' : 'Elective' }}</p></div>
                            <x-status-badge :status="$enrollment->status" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <section class="card" aria-labelledby="today-h">
            <div class="card-header"><h2 id="today-h" class="card-title">Today · {{ now()->format('l') }}</h2><a href="{{ route('student.timetable') }}" class="link text-sm">Week</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($todayClasses as $class)
                    <li class="flex gap-4 px-5 py-3 text-sm"><span class="w-24 shrink-0 tabular-nums text-ink-muted">{{ substr($class->start_time, 0, 5) }}–{{ substr($class->end_time, 0, 5) }}</span><span><span class="font-medium text-ink">{{ $class->course?->code }}</span> · {{ $class->venue }}</span></li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No classes scheduled today.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card" aria-labelledby="results-h">
            <div class="card-header"><h2 id="results-h" class="card-title">Recent results</h2><a href="{{ route('student.transcript') }}" class="link text-sm">Statement of result</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($recentResults as $result)
                    <li class="flex items-center justify-between px-5 py-3 text-sm"><span><span class="font-medium text-ink">{{ $result->course?->code }}</span> {{ $result->course?->name }}</span><span class="font-display text-lg font-semibold">{{ $result->grade }}</span></li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No published results yet.</li>
                @endforelse
            </ul>
        </section>
        <section class="card" aria-labelledby="ann-h">
            <div class="card-header"><h2 id="ann-h" class="card-title">Announcements</h2><a href="{{ route('notifications.index') }}" class="link text-sm">Notifications @if($unreadNotifications)<span class="badge-accent ml-1">{{ $unreadNotifications }}</span>@endif</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($recentAnnouncements as $announcement)
                    <li class="px-5 py-3"><p class="font-medium text-ink">{{ $announcement->title }}</p><p class="text-sm text-ink-muted">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 120) }}</p></li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No announcements right now.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
