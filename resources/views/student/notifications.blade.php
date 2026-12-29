@extends('layouts.app')
@section('title', 'Notifications · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Inbox" title="Notifications" subtitle="Results, registration decisions, fees and messages that concern you.">
        <a href="{{ route('notifications.preferences') }}" class="btn-ghost"><x-icon name="sliders-horizontal" class="h-4 w-4" /> Preferences</a>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary"><x-icon name="check" class="h-4 w-4" /> Mark all read</button></form>
    </x-page-header>
    @if($notifications->isEmpty())
        <x-empty title="You're all caught up" icon="bell" />
    @else
        <ul class="card divide-y divide-line" role="list">
            @foreach($notifications as $notification)
                @php($status = $notification->metadata['status'] ?? null)
                <li>
                    <a href="{{ $notification->action_url ? route('student.notifications.open', $notification) : route('student.notifications') }}" class="flex items-start gap-4 px-5 py-4 hover:bg-paper {{ $notification->is_read ? '' : 'bg-primary-50/40' }}">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notification->is_read ? 'bg-transparent' : 'bg-accent-500' }}" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-ink">{{ $notification->title }}</span>
                            <span class="block text-sm text-ink-soft">{{ $notification->message }}</span>
                            <span class="mt-1 block text-xs text-ink-muted">{{ $notification->getTimeAgo() }}@if($status) · {{ ucfirst($status) }}@endif @unless($notification->is_read)<span class="sr-only">(unread)</span>@endunless</span>
                        </span>
                        @if($notification->action_url)<x-icon name="chevron-right" class="mt-1 h-4 w-4 text-ink-muted" />@endif
                    </a>
                </li>
            @endforeach
        </ul>
        {{ method_exists($notifications, 'links') ? $notifications->links() : '' }}
    @endif
</div>
@endsection
