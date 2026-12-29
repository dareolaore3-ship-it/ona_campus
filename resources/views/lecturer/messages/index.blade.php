@extends('layouts.app')
@section('title', 'Messages · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Messages</h1><p class="page-subtitle">Your conversations</p></div>
    <div class="card">
        <div class="divide-y divide-secondary-100">
            @forelse($messages as $message)
                <div class="px-6 py-4 flex items-center justify-between hover:bg-secondary-50 transition-colors">
                    <div class="flex items-center gap-3">
                        @php $otherUser = $message->sender_id == auth()->id() ? $message->receiver : $message->sender; @endphp
                        <img src="{{ $otherUser->getAvatarUrl() }}" alt="" class="w-10 h-10 rounded-full object-cover">
                        <div>
                            <p class="text-sm font-medium text-secondary-800">{{ $otherUser->name }}</p>
                            <p class="text-xs text-secondary-500 truncate max-w-md">{{ $message->getExcerpt(60) }}</p>
                        </div>
                    </div>
                    <span class="text-xs text-secondary-400">{{ $message->getTimeAgo() }}</span>
                </div>
            @empty
                <div class="px-6 py-12 text-center text-secondary-400">No messages yet</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
