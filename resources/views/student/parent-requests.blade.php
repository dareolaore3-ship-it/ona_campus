@extends('layouts.app')
@section('title', 'Parent access · ' . institution_name())
@php $pending = $links->where('status', 'pending'); $past = $links->where('status', '!=', 'pending'); @endphp
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-page-header eyebrow="Privacy" title="Parent access" subtitle="You decide which parents or guardians can see your published results, attendance and fees. You can withdraw access at any time." />

    <section class="card" aria-labelledby="pending-h">
        <div class="card-header"><h2 id="pending-h" class="card-title">Waiting for your answer</h2>@if($pending->count())<span class="badge-warning">{{ $pending->count() }}</span>@endif</div>
        @forelse($pending as $link)
            <div class="flex flex-col gap-4 border-b border-line px-5 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">
                <div><p class="font-medium text-ink">{{ $link->parent?->user?->name }}</p><p class="text-sm text-ink-muted">Parent ID <span class="font-mono">{{ $link->parent?->parent_id ?? '—' }}</span> · asked {{ $link->requested_at?->format('j M Y, g:i a') ?? '—' }}</p></div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('student.parent-requests.approve', $link) }}">@csrf<button class="btn-primary btn-sm" type="submit">Accept Request</button></form>
                    <form method="POST" action="{{ route('student.parent-requests.reject', $link) }}">@csrf<button class="btn-secondary btn-sm text-danger-700" type="submit">Reject Request</button></form>
                </div>
            </div>
        @empty
            <p class="px-5 py-4 text-sm text-ink-muted">No requests waiting. A parent asks for access from their own account using your student number.</p>
        @endforelse
    </section>

    <section class="card" aria-labelledby="past-h">
        <div class="card-header"><h2 id="past-h" class="card-title">Connected and past requests</h2></div>
        @forelse($past as $link)
            <div class="flex flex-col gap-3 border-b border-line px-5 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">
                <div><p class="font-medium text-ink">{{ $link->parent?->user?->name }}</p><p class="text-sm text-ink-muted">Parent ID {{ $link->parent?->parent_id ?? '—' }} · {{ $link->updated_at?->format('j M Y') }}</p></div>
                <div class="flex items-center gap-3">
                    @if($link->revoked_at)<span class="badge-secondary">Access withdrawn</span>@else<x-status-badge :status="$link->status" />@endif
                    @if($link->status === 'approved')
                        <form method="POST" action="{{ route('student.parent-requests.revoke', $link) }}" onsubmit="return confirm('Withdraw this parent\'s access? They will immediately stop seeing your records.')">@csrf<button type="submit" class="btn-ghost btn-sm text-danger-700">Withdraw access</button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="px-5 py-4 text-sm text-ink-muted">No previous requests.</p>
        @endforelse
    </section>
</div>
@endsection
