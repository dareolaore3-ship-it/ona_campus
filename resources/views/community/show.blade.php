@extends('layouts.app')

@section('title', $discussion->title . ' - Community')

@section('content')
<div class="animate-fade-in max-w-4xl mx-auto">
    <!-- Back Link -->
    <a href="{{ route('community.index') }}" class="inline-flex items-center gap-1 text-sm text-secondary-500 hover:text-primary-600 transition-colors mb-4">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Back to Discussions
    </a>

    <!-- Discussion -->
    <div class="card mb-6">
        <div class="p-6">
            <div class="flex items-center gap-3 mb-4">
                <img src="{{ $discussion->user->getAvatarUrl() }}" alt="" class="w-10 h-10 rounded-full object-cover">
                <div>
                    <p class="text-sm font-medium text-secondary-800">{{ $discussion->user->name }}</p>
                    <div class="flex items-center gap-2 text-xs text-secondary-400">
                        <span>{{ $discussion->getTimeAgo() }}</span>
                        <span>&middot;</span>
                        <span class="badge-{{ $discussion->getCategoryColor() }} text-[10px]">{{ ucfirst($discussion->category) }}</span>
                    </div>
                </div>
            </div>

            <h1 class="text-xl font-bold text-secondary-900 mb-3">{{ $discussion->title }}</h1>
            <div class="prose max-w-none text-secondary-700">
                {{ $discussion->content }}
            </div>

            @if($discussion->tags)
                <div class="flex flex-wrap gap-2 mt-4">
                    @foreach($discussion->tags as $tag)
                        <span class="px-2.5 py-1 rounded-full bg-secondary-100 text-xs text-secondary-600">#{{ $tag }}</span>
                    @endforeach
                </div>
            @endif

            <div class="flex items-center gap-4 mt-6 pt-4 border-t border-secondary-100 text-sm text-secondary-500">
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    {{ $discussion->views }} views
                </span>
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    {{ $discussion->replies_count }} replies
                </span>
            </div>
        </div>
    </div>

    <!-- Comments -->
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-secondary-800 mb-4">{{ $discussion->comments->count() }} Replies</h2>

        <!-- Comment Form -->
        <div class="card p-5 mb-4">
            <form method="POST" action="{{ route('community.comments.store', $discussion) }}">
                @csrf
                <textarea name="content" rows="3" class="form-input" placeholder="Write your reply..." required></textarea>
                <div class="flex justify-end mt-3">
                    <button type="submit" class="btn-primary btn-sm">Post Reply</button>
                </div>
            </form>
        </div>

        <!-- Comments List -->
        <div class="space-y-3">
            @forelse($discussion->comments->whereNull('parent_id') as $comment)
                <div class="card p-5 {{ $comment->is_solution ? 'border-l-4 border-l-success-500' : '' }}" id="comment-{{ $comment->id }}">
                    <div class="flex items-start gap-3">
                        <img src="{{ $comment->user->getAvatarUrl() }}" alt="" class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-sm font-medium text-secondary-800">{{ $comment->user->name }}</span>
                                <span class="text-xs text-secondary-400">{{ $comment->getTimeAgo() }}</span>
                                @if($comment->is_solution)
                                    <span class="badge-success text-[10px]">Solution</span>
                                @endif
                            </div>
                            <p class="text-sm text-secondary-700">{{ $comment->content }}</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card p-8 text-center text-secondary-400">
                    <p>No replies yet. Be the first to reply!</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection