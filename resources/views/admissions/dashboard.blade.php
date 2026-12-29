@extends('layouts.app')
@section('title', 'Registry · ' . institution_name())
@php($breadcrumbs = ['Registry' => null])
@section('content')
<x-page-header eyebrow="Registry" title="Admissions & records" :subtitle="$institution->setting('admissions_open') ? 'Online applications are open.' : 'Online applications are closed. Open them in Rules & settings when you are ready.'">
    <a href="{{ route('registry.admissions') }}" class="btn-primary"><x-icon name="user-plus" class="h-4 w-4" /> Applications</a>
    <a href="{{ route('registry.registrations') }}" class="btn-secondary"><x-icon name="list-checks" class="h-4 w-4" /> Registration approvals @if($pendingRegistrations)<span class="badge-accent">{{ $pendingRegistrations }}</span>@endif</a>
</x-page-header>
<div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4 motion-stagger">
    <x-stat label="New" :value="$counts['submitted'] ?? 0" icon="mail" />
    <x-stat label="Under review" :value="$counts['under_review'] ?? 0" icon="eye" />
    <x-stat label="Admitted" :value="($counts['admitted'] ?? 0)" icon="badge-check" :hint="($counts['enrolled'] ?? 0) . ' enrolled'" />
    <x-stat label="Not admitted" :value="$counts['rejected'] ?? 0" icon="circle-x" tone="accent" />
</div>
<section class="card"><div class="card-header"><h2 class="card-title">Latest applications</h2><a href="{{ route('registry.admissions') }}" class="link text-sm">View all</a></div>
    <ul class="divide-y divide-line" role="list">
        @forelse($recent as $a)
            <li><a href="{{ route('registry.admissions.show', $a) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-paper"><span class="text-sm"><span class="font-medium text-ink">{{ $a->fullName() }}</span><span class="block text-xs text-ink-muted">{{ $a->reference }} · {{ $a->programme?->name }} · {{ $a->created_at->diffForHumans() }}</span></span><x-status-badge :status="$a->status" /></a></li>
        @empty
            <li class="p-6"><x-empty title="No applications yet" icon="user-plus" class="border-0" /></li>
        @endforelse
    </ul>
</section>
@endsection
