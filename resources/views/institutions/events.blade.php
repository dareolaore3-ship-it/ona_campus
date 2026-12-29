@extends('layouts.marketing')
@section('title', 'Events · ' . $institution->name)
@include('institutions._chrome')
@section('content')
@include('institutions._head', ['eyebrow' => 'On campus', 'title' => 'Events', 'lead' => 'Public lectures, ceremonies, open days and other events open to visitors.'])
<section class="mk-section pt-12"><div class="mk-container max-w-4xl">
    <h2 class="font-display text-2xl font-semibold text-ink">Upcoming</h2>
    <div class="mt-6">
        @forelse($upcoming as $event)
            <article class="flex gap-6 border-b border-line py-6">
                <div class="site-date" aria-hidden="true"><span class="site-date-m">{{ $event->starts_at->format('M') }}</span><span class="site-date-d">{{ $event->starts_at->format('d') }}</span></div>
                <div class="min-w-0">
                    <h3 class="font-display text-xl font-semibold text-ink">{{ $event->title }}</h3>
                    <p class="mt-1 text-sm text-ink-muted"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('l j F Y, g:i a') }}</time>@if($event->ends_at) – {{ $event->ends_at->format($event->ends_at->isSameDay($event->starts_at) ? 'g:i a' : 'j M, g:i a') }}@endif @if($event->venue)· {{ $event->venue }}@endif</p>
                    @if($event->description)<p class="mt-3 leading-7 text-ink-soft">{{ $event->description }}</p>@endif
                </div>
            </article>
        @empty
            <x-empty title="No upcoming public events" icon="calendar-days">Check back soon.</x-empty>
        @endforelse
    </div>
    @if($past->isNotEmpty())
        <h2 class="mt-14 font-display text-2xl font-semibold text-ink">Recent</h2>
        <ul class="mt-4 divide-y divide-line border-y border-line" role="list">@foreach($past as $event)<li class="flex justify-between gap-4 py-3 text-sm"><span class="font-medium text-ink">{{ $event->title }}</span><time class="shrink-0 text-ink-muted" datetime="{{ $event->starts_at->toDateString() }}">{{ $event->starts_at->format('j M Y') }}</time></li>@endforeach</ul>
    @endif
</div></section>
@endsection
