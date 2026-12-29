@extends('layouts.app')
@section('title', 'Events · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Calendar" title="Upcoming events" :subtitle="'Dates at ' . institution_name() . ' for people in your role.'">
        <a href="{{ route('calendar') }}" class="btn-secondary"><x-icon name="calendar-days" class="h-4 w-4" /> Academic calendar</a>
    </x-page-header>
    @if($events->isEmpty())
        <x-empty title="No upcoming events" icon="calendar">Events your institution publishes for you will appear here.</x-empty>
    @else
        <ol class="card divide-y divide-line" role="list">
            @foreach($events as $event)
                <li class="flex gap-4 px-5 py-5">
                    <span class="site-date shrink-0" aria-hidden="true"><span class="site-date-m">{{ $event->starts_at->format('M') }}</span><span class="site-date-d">{{ $event->starts_at->format('d') }}</span></span>
                    <div class="min-w-0">
                        <h2 class="font-display text-base font-semibold text-ink">{{ $event->title }}</h2>
                        <p class="mt-0.5 text-sm text-ink-muted"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('l j F, g:i a') }}</time>@if($event->ends_at) – {{ $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('g:i a') : $event->ends_at->format('j M, g:i a') }}@endif @if($event->venue)· {{ $event->venue }}@endif</p>
                        @if($event->description)<p class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-soft">{{ $event->description }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
        {{ $events->links() }}
    @endif
</div>
@endsection
