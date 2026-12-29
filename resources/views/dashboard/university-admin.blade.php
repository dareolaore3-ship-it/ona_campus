@extends('layouts.app')
@section('title', 'Institution overview · ' . institution_name())
@php
    $firstName = greeting_name(auth()->user()->name);
    $greeting = time_greeting();
    $queueItems = [
        ['count' => $queues['applications'], 'label' => 'Admission applications to decide', 'icon' => 'file-check', 'route' => route('registry.admissions')],
        ['count' => $queues['registrations'], 'label' => 'Course registrations awaiting approval', 'icon' => 'list-checks', 'route' => route('registry.registrations')],
        ['count' => $queues['results'], 'label' => 'Result batches submitted for review', 'icon' => 'notebook-pen', 'route' => route('universityadmin.results.review')],
        ['count' => $queues['payments'], 'label' => 'Fee payments to verify', 'icon' => 'receipt', 'route' => route('finance.index')],
    ];
    $openQueues = collect($queueItems)->where('count', '>', 0);
    $maxMonthly = max(1, (int) collect($monthlyEnrollments)->max('count'));
@endphp
@section('content')
<div class="space-y-8">
    <section class="university-hero motion-enter" aria-labelledby="welcome">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-300">{{ $term ? $term->name . ' · ' . $term->session?->name : 'No current term set' }}</p>
        <h1 id="welcome" class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ $greeting }}, {{ $firstName }}.</h1>
        <p class="mt-2 max-w-2xl text-white/70">{{ institution_name() }} · Course registration is {{ $registrationOpen ? 'open' : 'closed' }}</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('universityadmin.students') }}" class="btn bg-white text-ink hover:bg-paper"><x-icon name="users" class="h-4 w-4" /> Students</a>
            <a href="{{ route('universityadmin.academics') }}" class="btn border border-white/20 text-white hover:bg-white/10">Sessions &amp; terms</a>
            <a href="{{ route('universityadmin.announcements') }}" class="btn border border-white/20 text-white hover:bg-white/10">Post announcement</a>
        </div>
    </section>

    @if(! $term || ! $hasGradingScale)
        <section class="notice-card" aria-labelledby="setup-h">
            <h2 id="setup-h" class="font-semibold">Finish setting up your institution</h2>
            <ul class="mt-2 space-y-1 text-sm text-ink-muted">
                @unless($term)<li><a class="link" href="{{ route('universityadmin.academics') }}">Create a session and set the current term</a> so registration, timetables and results line up.</li>@endunless
                @unless($hasGradingScale)<li><a class="link" href="{{ route('universityadmin.grading') }}">Choose a grading scale</a>. Until then results use the platform's default 4.0 bands.</li>@endunless
            </ul>
        </section>
    @endif

    <section aria-label="Key figures" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4 motion-stagger">
        <x-stat label="Students" :value="number_format($stats['total_students'])" icon="graduation-cap" :hint="number_format($stats['active_students']) . ' active'" />
        <x-stat label="Lecturers" :value="number_format($stats['total_lecturers'])" icon="users" :hint="number_format($stats['active_lecturers']) . ' active'" />
        <x-stat label="Departments" :value="number_format($stats['total_departments'])" icon="building-2" :hint="number_format($stats['total_courses']) . ' active courses'" />
        <x-stat label="Attendance today" :value="number_format($stats['today_attendance'])" icon="clipboard-check" tone="accent" hint="Marks recorded since midnight" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.1fr_.9fr]">
        <section class="card" aria-labelledby="queue-h">
            <div class="card-header"><h2 id="queue-h" class="card-title">Needs your attention</h2><a href="{{ route('universityadmin.audit-log') }}" class="link text-sm">Audit log</a></div>
            @if($openQueues->isEmpty())
                <div class="card-body"><x-empty title="Nothing waiting on you" icon="circle-check">Applications, registrations, result batches and payments that need a decision will show up here.</x-empty></div>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach($openQueues as $item)
                        <li><a href="{{ $item['route'] }}" class="flex items-center gap-4 px-5 py-3.5 transition-colors hover:bg-primary-50/40 focus-visible:bg-primary-50/40">
                            <span class="stat-icon"><x-icon :name="$item['icon']" class="h-[18px] w-[18px]" /></span>
                            <span class="min-w-0 flex-1 text-sm text-ink">{{ $item['label'] }}</span>
                            <span class="font-display text-xl font-semibold tabular-nums">{{ number_format($item['count']) }}</span>
                            <x-icon name="chevron-right" class="h-4 w-4 text-ink-muted" />
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>
        <section class="card" aria-labelledby="enrol-h">
            <div class="card-header"><h2 id="enrol-h" class="card-title">Course registrations, last 6 months</h2></div>
            <div class="card-body">
                @if(collect($monthlyEnrollments)->isEmpty())
                    <x-empty title="No registrations in the last six months" icon="chart-column" />
                @else
                    <ul class="space-y-3" role="list">
                        @foreach($monthlyEnrollments as $row)
                            <li class="grid grid-cols-[4.5rem_1fr_3rem] items-center gap-3 text-sm">
                                <span class="text-ink-muted">{{ \Carbon\Carbon::createFromFormat('Y-m', $row->month)->format('M Y') }}</span>
                                <span class="progress-track" aria-hidden="true"><span class="progress-value block" style="width: {{ round($row->count / $maxMonthly * 100) }}%"></span></span>
                                <span class="text-right tabular-nums text-ink">{{ number_format($row->count) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card" aria-labelledby="dept-h">
            <div class="card-header"><h2 id="dept-h" class="card-title">Departments</h2><a href="{{ route('universityadmin.departments') }}" class="link text-sm">Manage</a></div>
            @if($departmentStats->isEmpty())
                <div class="card-body"><x-empty title="No departments yet" icon="building-2"><a class="link" href="{{ route('universityadmin.departments') }}">Add your first department</a> to start creating courses and students.</x-empty></div>
            @else
                <div class="overflow-x-auto"><table class="data-table">
                    <thead><tr><th scope="col">Department</th><th scope="col" class="num">Students</th><th scope="col" class="num">Staff</th><th scope="col" class="num">Courses</th></tr></thead>
                    <tbody>@foreach($departmentStats as $dept)<tr><td class="font-medium text-ink">{{ $dept->name }}</td><td class="num">{{ $dept->students_count }}</td><td class="num">{{ $dept->lecturers_count }}</td><td class="num">{{ $dept->courses_count }}</td></tr>@endforeach</tbody>
                </table></div>
            @endif
        </section>
        <section class="card" aria-labelledby="students-h">
            <div class="card-header"><h2 id="students-h" class="card-title">Newest students</h2><a href="{{ route('universityadmin.students') }}" class="link text-sm">All students</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($recentStudents->take(6) as $student)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="min-w-0"><a href="{{ route('registry.students.show', $student) }}" class="block truncate font-medium text-ink hover:underline">{{ $student->user?->name }}</a><span class="block text-xs text-ink-muted">{{ $student->student_id }} · Level {{ $student->year }}</span></span>
                        <x-status-badge :status="$student->enrollment_status" />
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No students yet. Add them from Students or enrol admitted applicants.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="card" aria-labelledby="ann-h">
        <div class="card-header"><h2 id="ann-h" class="card-title">Announcements</h2><a href="{{ route('universityadmin.announcements') }}" class="link text-sm">Manage</a></div>
        <ul class="divide-y divide-line" role="list">
            @forelse($recentAnnouncements as $announcement)
                <li class="px-5 py-3"><p class="font-medium text-ink">{{ $announcement->title }}</p><p class="text-sm text-ink-muted">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 140) }} · {{ $announcement->created_at?->diffForHumans() }}</p></li>
            @empty
                <li class="px-5 py-6 text-sm text-ink-muted">No announcements yet.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
