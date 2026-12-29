@extends('layouts.app')
@section('title', 'Notifications · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Notifications</h1><p class="page-subtitle">Your recent notifications</p></div>
    <div class="card">
        <div class="divide-y divide-secondary-100">
            @forelse($notifications as $notification)
                @php($notificationStatus = $notification->metadata['status'] ?? null)
                <a href="{{ $notification->action_url ? route('student.notifications.open', $notification) : route('student.notifications') }}" class="block px-6 py-4 {{ !$notification->is_read ? 'bg-primary-50/40' : '' }}">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-{{ $notification->getTypeColor() }}-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-{{ $notification->getTypeColor() }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-secondary-800">{{ $notification->title }}</p>
                            <p class="text-xs text-secondary-500 mt-0.5">{{ $notification->message }}</p>
                            <p class="text-[10px] text-secondary-400 mt-1">{{ $notification->getTimeAgo() }} · {{ $notification->is_read ? 'Read' : 'Unread' }} @if($notificationStatus) · {{ ucfirst($notificationStatus) }} @endif</p>
                        </div>
                    </div>
                </a>
            @empty
                <div class="px-6 py-12 text-center text-secondary-400">No notifications</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
