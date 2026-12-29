@extends('layouts.marketing')
@section('title', 'Programmes · ' . $institution->name)
@include('institutions._chrome')
@section('content')
<section class="border-b border-line"><div class="mk-container py-14 sm:py-20">
    <p class="mk-eyebrow">{{ $institution->name }}</p>
    <h1 class="mk-h1 mt-5 !text-5xl sm:!text-6xl">{{ $institution->isSchool() ? 'Classes & subjects' : 'Programmes' }}</h1>
    <p class="mk-lead">{{ $programmes->count() }} {{ \Illuminate\Support\Str::plural('option', $programmes->count()) }} offered. @if($admissionsOpen) Programmes marked “admitting” accept online applications now.@endif</p>
</div></section>
<section class="mk-section pt-10" x-data="{ q: '' }">
    <div class="mk-container">
        <label for="prog-search" class="sr-only">Search programmes</label>
        <div class="relative max-w-md"><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" /><input id="prog-search" x-model="q" type="search" class="form-input !pl-9" placeholder="Search by name, code or department"></div>
        @forelse($programmes->groupBy(fn ($p) => $p->department?->faculty?->name ?? $p->department?->name ?? 'Other programmes') as $group => $items)
            <h2 class="mt-12 font-display text-2xl font-semibold">{{ $group }}</h2>
            <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach($items as $programme)
                    <li x-show="!q || @js(\Illuminate\Support\Str::lower($programme->name . ' ' . $programme->code . ' ' . $programme->department?->name)).includes(q.toLowerCase())" class="card flex flex-col p-6">
                        <div class="flex items-start justify-between gap-3"><span class="mk-index">{{ $programme->code }}</span>@if($programme->admissions_open && $admissionsOpen)<span class="badge-accent">Admitting</span>@endif</div>
                        <h3 class="mt-5 font-display text-xl font-semibold">{{ $programme->name }}</h3>
                        <p class="mt-1 text-sm text-ink-muted">{{ collect([$programme->award, $programme->duration_years . ' ' . \Illuminate\Support\Str::plural('year', $programme->duration_years), $programme->department?->name])->filter()->join(' · ') }}</p>
                        @if($programme->description)<p class="mt-3 flex-1 text-sm leading-6 text-ink-soft">{{ $programme->description }}</p>@endif
                        @if($programme->admissions_open && $admissionsOpen)<a href="{{ route('institutions.apply', [$institution->slug, 'programme' => $programme->id]) }}" class="link mt-5 text-sm">Apply to this programme</a>@endif
                    </li>
                @endforeach
            </ul>
        @empty
            <x-empty title="Programmes are being added" icon="layers" class="mt-10">Check back soon or send the institution an enquiry.</x-empty>
        @endforelse
    </div>
</section>
@endsection
