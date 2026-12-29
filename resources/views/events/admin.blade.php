@extends('layouts.app')
@section('title', 'Events · ' . institution_name())
@section('content')
<div class="page-header"><div><h1 class="page-title">Events</h1><p class="page-subtitle">Open days, reunions, lectures, ceremonies and other dates. Public events also appear on your institution's public page when it is switched on.</p></div></div>

<details class="card mb-6 p-6" @if($errors->any()) open @endif>
    <summary class="cursor-pointer text-base font-bold text-secondary-900">Add an event</summary>
    <form method="POST" action="{{ route('universityadmin.events.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">
        @csrf
        @include('events.partials.fields', ['event' => null, 'prefix' => 'new'])
        <div class="md:col-span-2"><button type="submit" class="btn-primary">Publish event</button></div>
    </form>
</details>

<div class="table-wrap">
    <table class="data-table">
        <thead><tr><th scope="col">Event</th><th scope="col">When</th><th scope="col">Audience</th><th scope="col">Visibility</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        @forelse($events as $event)
            <tr>
                <td><p class="font-semibold text-secondary-900">{{ $event->title }}</p>@if($event->venue)<p class="text-xs text-secondary-500">{{ $event->venue }}</p>@endif</td>
                <td class="whitespace-nowrap text-sm">{{ $event->starts_at->format('j M Y, g:i a') }}</td>
                <td class="text-sm">{{ $audiences[$event->audience] ?? $event->audience }}</td>
                <td><span class="badge-{{ $event->status === 'published' ? 'success' : ($event->status === 'cancelled' ? 'danger' : 'secondary') }}">{{ ucfirst($event->status) }}</span> @if($event->is_public)<span class="badge-info">Public</span>@endif</td>
                <td class="whitespace-nowrap text-right">
                    <details class="inline-block text-left">
                        <summary class="btn-secondary btn-sm cursor-pointer">Edit</summary>
                        <form method="POST" action="{{ route('universityadmin.events.update', $event) }}" class="mt-3 grid w-[min(36rem,80vw)] gap-3 rounded-lg border border-border bg-white p-4 md:grid-cols-2">
                            @csrf @method('PUT')
                            @include('events.partials.fields', ['event' => $event, 'prefix' => 'e' . $event->id])
                            <div class="md:col-span-2"><button type="submit" class="btn-primary btn-sm">Save changes</button></div>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('universityadmin.events.destroy', $event) }}" class="inline" onsubmit="return confirm('Delete this event?')">@csrf @method('DELETE')<button type="submit" class="btn-ghost btn-sm text-danger-700">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-10 text-center text-sm text-secondary-500">No events yet. Add your first event above.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $events->links() }}</div>
@endsection
