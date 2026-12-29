@extends('layouts.app')
@section('title', 'Activity log · ' . brand_name())
@php $filtered = collect(request()->only(['severity', 'date_from', 'date_to', 'action']))->filter()->isNotEmpty(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Platform" title="Activity log" subtitle="Who changed what across the platform, newest first. Entries cannot be edited or deleted." />

    <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_.8fr_.8fr_.8fr_auto] lg:items-end" role="search" aria-label="Filter activity">
        <div><label for="action" class="form-label">Action</label><input id="action" name="action" value="{{ request('action') }}" class="form-input" placeholder="e.g. updated"></div>
        <div><label for="severity" class="form-label">Severity</label><select id="severity" name="severity" class="form-input"><option value="">Any</option>@foreach(['info', 'warning', 'error', 'critical'] as $s)<option value="{{ $s }}" @selected(request('severity') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div><label for="date_from" class="form-label">From</label><input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="form-input"></div>
        <div><label for="date_to" class="form-label">To</label><input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="form-input"></div>
        <div class="flex gap-2"><button class="btn-secondary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if($filtered)<a href="{{ route('superadmin.activity-logs') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($logs->isEmpty())
        <x-empty :title="$filtered ? 'Nothing matches these filters' : 'No activity recorded yet'" icon="history" />
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Activity log</caption>
                <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">What happened</th><th scope="col">Action</th><th scope="col">Severity</th></tr></thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap"><time datetime="{{ $log->created_at?->toIso8601String() }}" title="{{ $log->created_at?->format('j M Y, H:i') }}">{{ $log->getTimeAgo() }}</time></td>
                            <td class="whitespace-nowrap">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="max-w-lg text-ink">{{ $log->description ?: '—' }}</td>
                            <td><code class="font-mono text-xs text-ink-soft">{{ $log->action }}</code></td>
                            <td><span class="badge-{{ $log->getSeverityColor() }}">{{ ucfirst((string) $log->severity) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    @endif
</div>
@endsection
