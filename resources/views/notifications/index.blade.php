@extends('layouts.app')
@section('title', 'Notifications')
@php($breadcrumbs = ['Notifications' => null])
@section('content')
<x-page-header eyebrow="Inbox" title="Notifications">
    <a href="{{ route('notifications.preferences') }}" class="btn-ghost"><x-icon name="sliders-horizontal" class="h-4 w-4" /> Preferences</a>
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary"><x-icon name="check" class="h-4 w-4" /> Mark all read</button></form>
</x-page-header>
<nav class="tabs mb-5" aria-label="Filter notifications">
    <a href="{{ route('notifications.index') }}" class="tab {{ ! request('filter') && ! request('category') ? 'active' : '' }}">All</a>
    <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="tab {{ request('filter') === 'unread' ? 'active' : '' }}">Unread</a>
    @foreach($categories as $key => $label)<a href="{{ route('notifications.index', ['category' => $key]) }}" class="tab {{ request('category') === $key ? 'active' : '' }}">{{ $label }}</a>@endforeach
</nav>
<div class="card divide-y divide-line">
    @forelse($notifications as $n)
        <a href="{{ route('notifications.go', $n) }}" class="flex items-start gap-4 px-5 py-4 hover:bg-paper {{ $n->is_read ? '' : 'bg-primary-50/40' }}">
            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->is_read ? 'bg-transparent' : 'bg-accent-500' }}" aria-hidden="true"></span>
            <span class="min-w-0 flex-1"><span class="block font-medium text-ink">{{ $n->title }}</span><span class="block text-sm text-ink-soft">{{ $n->message }}</span><span class="mt-1 block text-xs text-ink-muted">{{ $n->created_at->diffForHumans() }}@if($n->category) · {{ $categories[$n->category] ?? \Illuminate\Support\Str::headline($n->category) }}@endif @unless($n->is_read)<span class="sr-only">(unread)</span>@endunless</span></span>
            <x-icon name="chevron-right" class="mt-1 h-4 w-4 text-ink-muted" />
        </a>
    @empty
        <div class="p-6"><x-empty title="You're all caught up" icon="bell" class="border-0" /></div>
    @endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
