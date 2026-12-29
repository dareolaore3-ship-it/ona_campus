@extends('layouts.app')
@section('title', 'Calendar · ' . institution_name())
@php($breadcrumbs = ['Calendar' => null])
@section('content')
<x-page-header eyebrow="Campus" title="Academic calendar" subtitle="Key dates, upcoming events and your examinations in one place." />
<div class="grid gap-6 lg:grid-cols-3">
    <section class="card lg:col-span-2" aria-labelledby="dates-h">
        <div class="card-header"><h2 id="dates-h" class="card-title">Key dates</h2></div>
        <ol class="divide-y divide-line" role="list">
            @forelse($entries as $entry)
                <li class="flex items-start gap-4 px-5 py-4">
                    <span class="flex w-14 shrink-0 flex-col items-center rounded-md border border-line bg-paper py-1.5" aria-hidden="true"><span class="text-[10px] font-semibold uppercase text-accent-600">{{ $entry->starts_on->format('M') }}</span><span class="font-display text-xl font-semibold leading-none">{{ $entry->starts_on->format('d') }}</span></span>
                    <div><p class="font-medium">{{ $entry->title }}</p><p class="text-sm text-ink-muted"><time datetime="{{ $entry->starts_on->toDateString() }}">{{ $entry->starts_on->format('l j F Y') }}</time>@if($entry->ends_on) – {{ $entry->ends_on->format('j F') }}@endif · {{ \App\Models\CalendarEntry::CATEGORIES[$entry->category] ?? $entry->category }}</p></div>
                </li>
            @empty
                <li class="px-5 py-6 text-sm text-ink-muted">Your institution has not published calendar dates yet.</li>
            @endforelse
        </ol>
    </section>
    <div class="space-y-6">
        <section class="card"><div class="card-header"><h2 class="card-title">Examinations</h2></div>
            <ul class="divide-y divide-line text-sm" role="list">@forelse($exams as $e)<li class="px-5 py-3"><span class="font-medium">{{ $e->course->code }}</span> · {{ $e->exam_date ? \Illuminate\Support\Carbon::parse($e->exam_date)->format('D j M') : $e->day }} {{ substr($e->start_time, 0, 5) }}<span class="block text-xs text-ink-muted">{{ $e->venue }}</span></li>@empty<li class="px-5 py-4 text-ink-muted">No examinations scheduled.</li>@endforelse</ul>
        </section>
        <section class="card"><div class="card-header"><h2 class="card-title">Events</h2><a href="{{ route('events.index') }}" class="link text-xs">All events</a></div>
            <ul class="divide-y divide-line text-sm" role="list">@forelse($events as $ev)<li class="px-5 py-3"><span class="font-medium">{{ $ev->title }}</span><span class="block text-xs text-ink-muted">{{ $ev->starts_at->format('D j M, g:i a') }}</span></li>@empty<li class="px-5 py-4 text-ink-muted">No upcoming events.</li>@endforelse</ul>
        </section>
    </div>
</div>
@endsection
