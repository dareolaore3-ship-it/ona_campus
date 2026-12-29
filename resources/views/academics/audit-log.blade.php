@extends('layouts.app')
@section('title', 'Audit log')
@php($breadcrumbs = ['Audit log' => null])
@section('content')
<x-page-header eyebrow="Governance" title="Audit log" subtitle="Sensitive actions at your institution: results, corrections, attendance changes, fees, admissions and settings." />
<form method="GET" class="mb-4 flex max-w-md gap-2"><label class="sr-only" for="act">Filter by action</label><input id="act" name="action" value="{{ request('action') }}" class="form-input" placeholder="e.g. results, finance, attendance"><button class="btn-secondary">Filter</button></form>
<div class="table-wrap"><table class="data-table"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Detail</th></tr></thead><tbody>
@forelse($logs as $log)
    <tr><td class="whitespace-nowrap text-xs">{{ $log->created_at->format('j M Y H:i') }}</td><td class="text-sm">{{ $log->user?->name ?? 'System' }}</td><td><code class="rounded bg-paper px-1.5 py-0.5 text-xs">{{ $log->action }}</code></td><td class="text-sm">{{ $log->description }}</td></tr>
@empty
    <tr><td colspan="4" class="text-center text-ink-muted">No entries yet.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
