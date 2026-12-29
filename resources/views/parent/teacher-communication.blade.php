@extends('layouts.app')
@section('title', 'Message Level Advisor · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Message Level Advisor</h1><p class="page-subtitle">Use the existing academic communication channel to reach the appropriate level advisor.</p></div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card">
            <div class="px-4 py-3 border-b border-secondary-100"><h3 class="font-semibold text-sm">Academic contacts</h3></div>
            <div class="divide-y divide-secondary-100">
                @forelse($lecturers as $lecturer)
                    <a href="{{ route('parent.teacher-communication', ['lecturer_id' => $lecturer->id]) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-secondary-50 transition-colors {{ $selectedLecturerId == $lecturer->id ? 'bg-primary-50' : '' }}">
                        <img src="{{ $lecturer->user->getAvatarUrl() }}" alt="" class="w-9 h-9 rounded-full object-cover">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-secondary-800 truncate">{{ $lecturer->user->name }}</p>
                            <p class="text-xs text-secondary-400 truncate">{{ $lecturer->specialization }}</p>
                        </div>
                    </a>
                @empty
                    <div class="px-4 py-8 text-center text-secondary-400 text-sm">No academic contacts available</div>
                @endforelse
            </div>
        </div>
        <div class="lg:col-span-2 card flex flex-col">
            @if($selectedLecturerId)
                <div class="px-4 py-3 border-b border-secondary-100"><h3 class="font-semibold text-sm">Conversation</h3></div>
                <div class="flex-1 p-4 space-y-3 overflow-y-auto max-h-96">
                    @forelse($messages as $msg)
                        <div class="flex {{ $msg->sender_id == auth()->id() ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[70%] px-4 py-2 rounded-xl {{ $msg->sender_id == auth()->id() ? 'bg-primary-600 text-white' : 'bg-secondary-100 text-secondary-700' }} text-sm">
                                <p>{{ $msg->content }}</p>
                                <p class="text-[10px] mt-1 {{ $msg->sender_id == auth()->id() ? 'text-primary-200' : 'text-secondary-400' }}">{{ $msg->created_at->format('M d, g:i A') }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary-400 py-8">No messages yet. Start the conversation!</div>
                    @endforelse
                </div>
                <div class="p-4 border-t border-secondary-100">
                    <form method="POST" action="{{ route('parent.teacher-communication.send') }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="receiver_id" value="{{ $lecturers->firstWhere('id', (int) $selectedLecturerId)?->user_id }}">
                        <input type="text" name="content" class="form-input flex-1" placeholder="Type a message..." required>
                        <button type="submit" class="btn-primary btn-sm">Send</button>
                    </form>
                </div>
            @else
                <div class="flex-1 flex items-center justify-center text-secondary-400">Select an academic contact to start messaging</div>
            @endif
        </div>
    </div>
</div>
@endsection
