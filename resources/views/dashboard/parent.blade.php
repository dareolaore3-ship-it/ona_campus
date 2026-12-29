@extends('layouts.app')
@section('title', 'Family overview · ' . institution_name())
@php
    $selectedChild = $children->firstWhere('id', (int) request('child')) ?? $children->first();
    $summary = $selectedChild ? $childSummaries[$selectedChild->id] : null;
    $firstName = greeting_name(auth()->user()->name);
    $greeting = time_greeting();
    $currency = current_institution()?->setting('currency') ?? 'NGN';
    $threshold = (float) (current_institution()?->setting('attendance_threshold') ?? 75);
@endphp
@section('content')
<div class="space-y-8">
    <section class="university-hero motion-enter" aria-labelledby="welcome">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-300">{{ $term ? $term->name . ' · ' . $term->session?->name : 'Family portal' }}</p>
        <h1 id="welcome" class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ $greeting }}, {{ $firstName }}.</h1>
        <p class="mt-2 max-w-2xl text-white/70">
            @if($selectedChild) Following {{ $children->count() }} {{ \Illuminate\Support\Str::plural('student', $children->count()) }} with their consent. @else Connect your child's student account to follow their progress. @endif
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            @if($selectedChild)
                <a href="{{ route('parent.children.performance', $selectedChild) }}" class="btn bg-white text-ink hover:bg-paper"><x-icon name="chart-column" class="h-4 w-4" /> Academic profile</a>
                <a href="{{ route('parent.teacher-communication') }}" class="btn border border-white/20 text-white hover:bg-white/10">Message level adviser</a>
            @endif
            <a href="{{ route('parent.connect-child') }}" class="btn {{ $selectedChild ? 'border border-white/20 text-white hover:bg-white/10' : 'bg-white text-ink hover:bg-paper' }}"><x-icon name="user-plus" class="h-4 w-4" /> Connect a child</a>
        </div>
    </section>

    @if($pendingLinks > 0)
        <section class="notice-card" aria-labelledby="pending-h">
            <h2 id="pending-h" class="font-semibold">{{ $pendingLinks }} connection {{ \Illuminate\Support\Str::plural('request', $pendingLinks) }} waiting for student approval</h2>
            <p class="text-sm text-ink-muted">Students approve requests from their own account. Nothing is shared with you until they do. <a class="link" href="{{ route('parent.connect-child') }}">View requests</a></p>
        </section>
    @endif

    @if($children->isEmpty())
        <section class="card"><div class="card-body">
            <x-empty title="No connected students yet" icon="heart-handshake">Enter your child's student ID on <a class="link" href="{{ route('parent.connect-child') }}">Connect a child</a>. They will get a request to approve, and their results, attendance and fees appear here once they do.</x-empty>
        </div></section>
    @else
        @if($children->count() > 1)
            <nav aria-label="Choose a student" class="tabs overflow-x-auto">
                @foreach($children as $child)
                    <a href="{{ route('parent.dashboard', ['child' => $child->id]) }}" class="tab {{ $child->id === $selectedChild->id ? 'active' : '' }}" @if($child->id === $selectedChild->id) aria-current="page" @endif>{{ $child->user->name }}</a>
                @endforeach
            </nav>
        @endif

        <section aria-labelledby="child-h" class="space-y-4">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                <h2 id="child-h" class="font-display text-2xl font-semibold text-ink">{{ $selectedChild->user->name }}</h2>
                <p class="text-sm text-ink-muted">{{ $selectedChild->student_id }} · {{ $selectedChild->programme?->name ?? $selectedChild->department?->name ?? 'Department not assigned' }} · Level {{ $selectedChild->year }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4 motion-stagger">
                <x-stat label="CGPA" :value="$summary['cgpa'] !== null ? number_format($summary['cgpa'], 2) : '—'" icon="award" :hint="$summary['cgpa'] !== null ? 'Published results only' : 'Appears when results are published'" />
                <x-stat label="Attendance" :value="$summary['attendance'] !== null ? $summary['attendance'] . '%' : '—'" icon="clipboard-check" :hint="$summary['attendance'] === null ? 'No classes marked yet' : ($summary['attendance'] < $threshold ? 'Below the required ' . $threshold . '%' : 'Required: ' . $threshold . '%')" />
                <x-stat label="Registered courses" :value="$summary['courses']" icon="book-open" hint="This term" />
                <x-stat label="Fees outstanding" :value="money(max(0, $summary['balance']), $currency)" icon="wallet" tone="accent" :hint="$summary['balance'] > 0 ? 'See fees for details' : 'Nothing outstanding'" />
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card" aria-labelledby="results-h">
                <div class="card-header"><h2 id="results-h" class="card-title">Recent results</h2><a href="{{ route('parent.academic-progress', ['student_id' => $selectedChild->id]) }}" class="link text-sm">Academic progress</a></div>
                <ul class="divide-y divide-line" role="list">
                    @forelse($summary['recent_results'] as $result)
                        <li class="flex items-center justify-between px-5 py-3 text-sm"><span><span class="font-medium text-ink">{{ $result->course?->code }}</span> {{ $result->course?->name }}</span><span class="font-display text-lg font-semibold">{{ $result->grade }}</span></li>
                    @empty
                        <li class="px-5 py-6 text-sm text-ink-muted">No published results yet.</li>
                    @endforelse
                </ul>
            </section>
            <section class="card" aria-labelledby="links-h">
                <div class="card-header"><h2 id="links-h" class="card-title">For {{ greeting_name($selectedChild->user->name) }}</h2></div>
                <ul class="divide-y divide-line" role="list">
                    @foreach([
                        ['route' => $summary['has_invoices'] ? route('parent.fees') : route('parent.fee-tracking'), 'label' => 'Fees and receipts', 'icon' => 'receipt'],
                        ['route' => route('parent.attendance-reports', ['student_id' => $selectedChild->id]), 'label' => 'Attendance report', 'icon' => 'clipboard-check'],
                        ['route' => route('parent.children.timetable', $selectedChild), 'label' => 'Class timetable', 'icon' => 'calendar-days'],
                        ['route' => route('parent.academic-report', ['student_id' => $selectedChild->id]), 'label' => 'Termly academic report', 'icon' => 'file-text'],
                    ] as $item)
                        <li><a href="{{ $item['route'] }}" class="flex items-center gap-3 px-5 py-3.5 text-sm text-ink transition-colors hover:bg-primary-50/40"><x-icon :name="$item['icon']" class="h-4 w-4 text-primary-700" /><span class="flex-1">{{ $item['label'] }}</span><x-icon name="chevron-right" class="h-4 w-4 text-ink-muted" /></a></li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif

    <section class="card" aria-labelledby="ann-h">
        <div class="card-header"><h2 id="ann-h" class="card-title">Announcements for families</h2><a href="{{ route('notifications.index') }}" class="link text-sm">Notifications @if($unreadNotifications)<span class="badge-accent ml-1">{{ $unreadNotifications }}</span>@endif</a></div>
        <ul class="divide-y divide-line" role="list">
            @forelse($recentAnnouncements as $announcement)
                <li class="px-5 py-3"><p class="font-medium text-ink">{{ $announcement->title }}</p><p class="text-sm text-ink-muted">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 140) }}</p></li>
            @empty
                <li class="px-5 py-6 text-sm text-ink-muted">No announcements right now.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
