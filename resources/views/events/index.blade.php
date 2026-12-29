@extends('layouts.app')
@section('title', 'Events · ' . institution_name())
@section('content')
<div class="page-header"><div><h1 class="page-title">Upcoming events</h1><p class="page-subtitle">Events at {{ institution_name() }} for people in your role.</p></div></div>
<div class="space-y-3">
    @forelse($events as $event)
        <article class="card flex flex-col gap-3 p-5 sm:flex-row sm:items-start">
            <div class="flex w-16 shrink-0 flex-col items-center rounded-lg bg-primary-50 py-2 text-primary-800" aria-hidden="true"><span class="text-xs font-bold uppercase">{{ $event->starts_at->format('M') }}</span><span class="text-2xl font-extrabold leading-none">{{ $event->starts_at->format('d') }}</span></div>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-secondary-900">{{ $event->title }}</h2>
                <p class="mt-1 text-sm text-secondary-600"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('l j F Y, g:i a') }}</time>@if($event->venue) · {{ $event->venue }}@endif</p>
                @if($event->description)<p class="mt-2 whitespace-pre-line text-sm leading-6 text-secondary-700">{{ $event->description }}</p>@endif
            </div>
        </article>
    @empty
        <div class="empty-state"><p class="font-semibold text-secondary-800">No upcoming events</p><p class="mt-1 text-sm text-secondary-500">Events your institution publishes for you will appear here.</p></div>
    @endforelse
</div>
<div class="mt-6">{{ $events->links() }}</div>
@endsection
