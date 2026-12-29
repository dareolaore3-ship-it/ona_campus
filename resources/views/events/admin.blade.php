@extends('layouts.app')
@section('title', 'Events · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Communication" title="Events" subtitle="Open days, lectures, ceremonies and other dates. Public events also appear on your institution's website when it is switched on.">
        <a href="#new-event" class="btn-primary"><x-icon name="calendar-plus" class="h-4 w-4" /> Add event</a>
    </x-page-header>

    @if($events->isEmpty())
        <x-empty title="No events yet" icon="calendar">Add the first event below. Students, staff and parents see the events meant for them on their Events page.</x-empty>
    @else
        <ul class="card divide-y divide-line" role="list">
            @foreach($events as $event)
                <li>
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center gap-4 px-5 py-4 hover:bg-primary-50/40 [&::-webkit-details-marker]:hidden">
                            <span class="site-date shrink-0" aria-hidden="true"><span class="site-date-m">{{ $event->starts_at->format('M') }}</span><span class="site-date-d">{{ $event->starts_at->format('d') }}</span></span>
                            <span class="min-w-0 flex-1"><span class="block font-medium text-ink">{{ $event->title }}</span><span class="block text-xs text-ink-muted">{{ $event->starts_at->format('D j M Y, g:i a') }}@if($event->venue) · {{ $event->venue }}@endif · {{ $audiences[$event->audience] ?? $event->audience }}</span></span>
                            <span class="hidden shrink-0 gap-1 sm:flex"><x-status-badge :status="$event->status" />@if($event->is_public)<span class="badge-info">Public</span>@endif</span>
                            <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-ink-muted transition group-open:rotate-180" />
                        </summary>
                        <div class="border-t border-line bg-paper/60 px-5 py-5">
                            <form method="POST" action="{{ route('universityadmin.events.update', $event) }}" class="space-y-4">
                                @csrf @method('PUT')
                                @include('events.partials.fields', ['event' => $event, 'prefix' => 'e' . $event->id])
                                <button type="submit" class="btn-primary btn-sm">Save changes</button>
                            </form>
                            <form method="POST" action="{{ route('universityadmin.events.destroy', $event) }}" class="mt-3" onsubmit="return confirm('Delete this event?')">@csrf @method('DELETE')<button type="submit" class="btn-ghost btn-sm text-danger-700"><x-icon name="trash-2" class="h-3.5 w-3.5" /> Delete event</button></form>
                        </div>
                    </details>
                </li>
            @endforeach
        </ul>
        {{ $events->links() }}
    @endif

    <section id="new-event" class="card scroll-mt-24" aria-labelledby="new-ev-h">
        <div class="card-header"><h2 id="new-ev-h" class="card-title">Add an event</h2></div>
        <form method="POST" action="{{ route('universityadmin.events.store') }}" class="card-body space-y-5">
            @csrf
            @if($errors->any())<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>The event was not saved. Check the fields.</span></div>@endif
            @include('events.partials.fields', ['event' => null, 'prefix' => 'new'])
            <button type="submit" class="btn-primary">Save event</button>
        </form>
    </section>
</div>
@endsection
