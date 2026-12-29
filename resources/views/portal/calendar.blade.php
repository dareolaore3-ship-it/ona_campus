@extends('layouts.app')
@section('title', 'Calendar · ' . institution_name())
@php($breadcrumbs = ['Calendar' => null])
@php($tone = ['registration' => 'badge-info', 'examination' => 'badge-warning', 'exam' => 'badge-warning', 'deadline' => 'badge-danger', 'holiday' => 'badge-success', 'session' => 'badge-secondary', 'event' => 'badge-accent', 'academic' => 'badge-secondary'])
@section('content')
<x-page-header eyebrow="Campus" title="Academic calendar" :subtitle="($term ? $term->name . ' · ' . $term->session?->name . '. ' : '') . 'Sessions, registration and exam periods, holidays and deadlines that apply to you.'" />

@if($next)
    <section class="notice-card mb-8" aria-label="Next key date">
        <p class="eyebrow">Next up</p>
        <p class="font-display text-xl font-semibold text-ink">{{ $next['title'] }}</p>
        <p class="mt-1 text-sm text-ink-muted"><time datetime="{{ $next['date']->toDateString() }}">{{ $next['date']->format('l j F Y') }}</time>@if($next['until']) – {{ $next['until']->format('j F Y') }}@endif · {{ $next['date']->isFuture() ? $next['date']->diffForHumans(['parts' => 1]) : 'now' }}</p>
    </section>
@endif

<div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
    <div>
        @forelse($months as $month => $items)
            <section class="mb-8" aria-labelledby="m-{{ \Illuminate\Support\Str::slug($month) }}">
                <h2 id="m-{{ \Illuminate\Support\Str::slug($month) }}" class="mb-3 font-display text-lg font-semibold text-ink">{{ $month }}</h2>
                <ol class="card divide-y divide-line" role="list">
                    @foreach($items as $item)
                        <li class="flex items-start gap-4 px-5 py-4 {{ $item['date']->isPast() && !($item['until'] && $item['until']->isFuture()) && !$item['date']->isToday() ? 'opacity-60' : '' }}">
                            <span class="flex w-12 shrink-0 flex-col items-center rounded-md border border-line bg-paper py-1.5" aria-hidden="true"><span class="text-[10px] font-semibold uppercase text-primary-700">{{ $item['date']->format('D') }}</span><span class="font-display text-xl font-semibold leading-none text-ink">{{ $item['date']->format('d') }}</span></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-ink">{{ $item['title'] }}</p>
                                <p class="text-sm text-ink-muted"><time datetime="{{ $item['date']->toDateString() }}">{{ $item['date']->format('j M Y') }}</time>@if($item['until']) – {{ $item['until']->format('j M Y') }}@endif @if($item['note'])· {{ $item['note'] }}@endif</p>
                            </div>
                            <span class="{{ $tone[$item['category']] ?? 'badge-secondary' }} shrink-0">{{ $item['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @empty
            <x-empty title="No dates published yet" icon="calendar-days">Your institution has not published calendar dates for your role yet.</x-empty>
        @endforelse
    </div>
    <aside>
        <section class="card"><div class="card-header"><h2 class="card-title">Upcoming events</h2><a href="{{ route('events.index') }}" class="link text-xs">All events</a></div>
            <ul class="divide-y divide-line text-sm" role="list">@forelse($events as $ev)<li class="px-5 py-3"><span class="font-medium text-ink">{{ $ev->title }}</span><span class="block text-xs text-ink-muted">{{ $ev->starts_at->format('D j M, g:i a') }}</span></li>@empty<li class="px-5 py-4 text-ink-muted">No upcoming events.</li>@endforelse</ul>
        </section>
    </aside>
</div>
@endsection
