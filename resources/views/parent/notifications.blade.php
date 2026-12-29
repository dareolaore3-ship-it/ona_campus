@extends('layouts.app')
@section('title', 'Notifications · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Notifications</h1><p class="page-subtitle">Your notifications</p></div>
    <div class="card">
        <div class="divide-y divide-secondary-100">
            @forelse($notifications as $notification)
                <div class="px-6 py-4">
                    <p class="text-sm font-medium text-secondary-800">{{ $notification->title }}</p>
                    <p class="text-xs text-secondary-500 mt-1">{{ $notification->message }}</p>
                    <p class="text-[10px] text-secondary-400 mt-1">{{ $notification->getTimeAgo() }}</p>
                </div>
            @empty
                <div class="px-6 py-12 text-center text-secondary-400">No notifications</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
