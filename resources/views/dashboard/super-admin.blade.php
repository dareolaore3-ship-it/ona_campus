@extends('layouts.app')
@section('title', 'Platform overview · ' . brand_name())
@php
    $firstName = greeting_name(auth()->user()->name);
    $storagePct = (float) ($systemHealth['storage_status']['usage_percent'] ?? 0);
    $healthy = $systemHealth['database_status'] && $storagePct < 95;
    $totalRoleUsers = max(1, array_sum($roleDistribution));
@endphp
@section('content')
<div class="space-y-8">
    <section class="university-hero motion-enter" aria-labelledby="welcome">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-300">{{ brand_name() }} · Platform administration</p>
        <h1 id="welcome" class="mt-3 font-display text-3xl font-semibold sm:text-4xl">Welcome back, {{ $firstName }}.</h1>
        <p class="mt-2 max-w-2xl text-white/70">{{ number_format($stats['active_universities']) }} of {{ number_format($stats['total_universities']) }} institutions active · {{ number_format($stats['active_users']) }} active accounts</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('superadmin.universities.create') }}" class="btn bg-white text-ink hover:bg-paper"><x-icon name="plus" class="h-4 w-4" /> Add institution</a>
            <a href="{{ route('superadmin.users') }}" class="btn border border-white/20 text-white hover:bg-white/10">Users</a>
            <a href="{{ route('superadmin.settings') }}" class="btn border border-white/20 text-white hover:bg-white/10">Platform settings</a>
        </div>
    </section>

    @if($newEnquiries > 0 || $suspendedUniversities > 0 || ! $healthy)
        <section class="notice-card space-y-1" aria-labelledby="attention-h">
            <h2 id="attention-h" class="font-semibold">Needs attention</h2>
            <ul class="space-y-1 text-sm text-ink-muted">
                @if($newEnquiries > 0)<li><a class="link" href="{{ route('superadmin.enquiries') }}">{{ $newEnquiries }} new platform {{ \Illuminate\Support\Str::plural('enquiry', $newEnquiries) }}</a> waiting for a reply.</li>@endif
                @if($suspendedUniversities > 0)<li>{{ $suspendedUniversities }} {{ \Illuminate\Support\Str::plural('institution', $suspendedUniversities) }} suspended. <a class="link" href="{{ route('superadmin.universities') }}">Review institutions</a></li>@endif
                @unless($systemHealth['database_status'])<li>The database connection check failed.</li>@endunless
                @if($storagePct >= 95)<li>Server storage is {{ number_format($storagePct, 0) }}% full.</li>@endif
            </ul>
        </section>
    @endif

    <section aria-label="Key figures" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4 motion-stagger">
        <x-stat label="Institutions" :value="number_format($stats['total_universities'])" icon="landmark" :hint="number_format($stats['active_universities']) . ' active'" />
        <x-stat label="Students" :value="number_format($stats['total_students'])" icon="graduation-cap" hint="Accounts across all institutions" />
        <x-stat label="Lecturers" :value="number_format($stats['total_lecturers'])" icon="users" :hint="number_format($stats['total_admins']) . ' institution administrators'" />
        <x-stat label="Parents" :value="number_format($stats['total_parents'])" icon="heart-handshake" tone="accent" :hint="number_format($stats['total_users']) . ' accounts in total'" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_.65fr]">
        <section class="card" aria-labelledby="unis-h">
            <div class="card-header"><h2 id="unis-h" class="card-title">Institutions</h2><a href="{{ route('superadmin.universities') }}" class="link text-sm">All institutions</a></div>
            @if($recentUniversities->isEmpty())
                <div class="card-body"><x-empty title="No institutions yet" icon="landmark"><a class="link" href="{{ route('superadmin.universities.create') }}">Add the first institution</a> and assign its administrator.</x-empty></div>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach($recentUniversities as $university)
                        <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <div class="min-w-0"><a href="{{ route('superadmin.universities.edit', $university) }}" class="block truncate font-medium text-ink hover:underline">{{ $university->name }}</a><p class="truncate text-xs text-ink-muted">{{ $university->code }} · {{ $university->admin?->name ? 'Admin: ' . $university->admin->name : 'No administrator assigned' }}</p></div>
                            <x-status-badge :status="$university->status ?? 'active'" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <section class="card" aria-labelledby="health-h">
            <div class="card-header"><h2 id="health-h" class="card-title">System health</h2><span class="{{ $healthy ? 'badge-success' : 'badge-danger' }}">{{ $healthy ? 'Healthy' : 'Check' }}</span></div>
            <div class="card-body space-y-4">
                <dl class="kv">
                    <dt>Database</dt><dd>{{ $systemHealth['database_status'] ? 'Connected' : 'Unavailable' }}</dd>
                    <dt>Storage used</dt><dd>{{ number_format($storagePct, 1) }}%</dd>
                    <dt>PHP</dt><dd>{{ $systemHealth['php_version'] }}</dd>
                    <dt>Laravel</dt><dd>{{ $systemHealth['laravel_version'] }}</dd>
                </dl>
                <div class="progress-track" role="progressbar" aria-label="Storage used" aria-valuenow="{{ round($storagePct) }}" aria-valuemin="0" aria-valuemax="100"><span class="progress-value block" style="width: {{ min(100, $storagePct) }}%"></span></div>
            </div>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card" aria-labelledby="roles-h">
            <div class="card-header"><h2 id="roles-h" class="card-title">Accounts by role</h2><a href="{{ route('superadmin.reports') }}" class="link text-sm">Reports</a></div>
            <div class="card-body">
                @if(empty($roleDistribution))
                    <x-empty title="No accounts yet" icon="users" />
                @else
                    <ul class="space-y-3" role="list">
                        @foreach(collect($roleDistribution)->sortDesc() as $role => $count)
                            <li class="grid grid-cols-[minmax(7rem,9rem)_1fr_3rem] items-center gap-3 text-sm">
                                <span class="truncate text-ink-soft">{{ $role }}</span>
                                <span class="progress-track" aria-hidden="true"><span class="progress-value block" style="width: {{ round($count / $totalRoleUsers * 100) }}%"></span></span>
                                <span class="text-right tabular-nums text-ink">{{ number_format($count) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
        <section class="card" aria-labelledby="activity-h">
            <div class="card-header"><h2 id="activity-h" class="card-title">Recent activity</h2><a href="{{ route('superadmin.activity-logs') }}" class="link text-sm">Activity log</a></div>
            <ul class="divide-y divide-line" role="list">
                @forelse($recentActivity->take(8) as $log)
                    <li class="px-5 py-3 text-sm"><p class="truncate text-ink">{{ $log->description ?: $log->action }}</p><p class="text-xs text-ink-muted">{{ $log->user?->name ?? 'System' }} · <time datetime="{{ $log->created_at?->toIso8601String() }}">{{ $log->created_at?->diffForHumans() }}</time></p></li>
                @empty
                    <li class="px-5 py-6 text-sm text-ink-muted">No activity recorded yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
