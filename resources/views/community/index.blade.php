@extends('layouts.app')

@section('title', 'Community Discussions · ' . institution_name())

@section('content')
<div class="animate-fade-in">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="page-title">Community Discussions</h1>
            <p class="page-subtitle">Connect, share, and learn together</p>
        </div>
        <a href="{{ route('community.create') }}" class="btn-primary btn-sm self-start">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Discussion
        </a>
    </div>

    <!-- Filters -->
    <div class="card p-4 mb-6">
        <form method="GET" action="{{ route('community.index') }}" class="flex flex-wrap items-center gap-4">
            <div class="flex-1 min-w-[200px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search discussions..." class="form-input">
            </div>
            <select name="category" class="form-input w-auto">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                @endforeach
            </select>
            <select name="sort" class="form-input w-auto">
                <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Latest</option>
                <option value="popular" {{ request('sort') == 'popular' ? 'selected' : '' }}>Most Viewed</option>
                <option value="most_replied" {{ request('sort') == 'most_replied' ? 'selected' : '' }}>Most Replied</option>
            </select>
            <button type="submit" class="btn-primary btn-sm">Filter</button>
            @if(request()->hasAny(['search', 'category', 'sort']))
                <a href="{{ route('community.index') }}" class="btn-secondary btn-sm">Clear</a>
            @endif
        </form>
    </div>

    <!-- Pinned Discussions -->
    @if($pinnedDiscussions->count() > 0)
        <div class="mb-6">
            <h2 class="text-sm font-semibold text-secondary-500 uppercase tracking-wider mb-3">Pinned</h2>
            @foreach($pinnedDiscussions as $discussion)
                <div class="card card-hover mb-3 border-l-4 border-l-primary-500">
                    <div class="p-5">
                        <div class="flex items-start gap-4">
                            <img src="{{ $discussion->user->getAvatarUrl() }}" alt="" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="badge-primary text-[10px]">Pinned</span>
                                    <span class="badge-{{ $discussion->getCategoryColor() }} text-[10px]">{{ ucfirst($discussion->category) }}</span>
                                </div>
                                <a href="{{ route('community.show', $discussion) }}" class="text-lg font-semibold text-secondary-800 hover:text-primary-600 transition-colors">
                                    {{ $discussion->title }}
                                </a>
                                <p class="text-sm text-secondary-500 mt-1 line-clamp-2">{{ $discussion->getExcerpt(150) }}</p>
                                <div class="flex items-center gap-4 mt-3 text-xs text-secondary-400">
                                    <span>{{ $discussion->user->name }}</span>
                                    <span>{{ $discussion->getTimeAgo() }}</span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        {{ $discussion->views }}
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                        {{ $discussion->replies_count }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Discussions List -->
    <div class="space-y-3">
        @forelse($discussions as $discussion)
            <div class="card card-hover">
                <div class="p-5">
                    <div class="flex items-start gap-4">
                        <img src="{{ $discussion->user->getAvatarUrl() }}" alt="" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="badge-{{ $discussion->getCategoryColor() }} text-[10px]">{{ ucfirst($discussion->category) }}</span>
                                @if($discussion->isSolved())
                                    <span class="badge-success text-[10px]">Solved</span>
                                @endif
                            </div>
                            <a href="{{ route('community.show', $discussion) }}" class="text-base font-semibold text-secondary-800 hover:text-primary-600 transition-colors">
                                {{ $discussion->title }}
                            </a>
                            <p class="text-sm text-secondary-500 mt-1 line-clamp-2">{{ $discussion->getExcerpt(150) }}</p>
                            <div class="flex items-center gap-4 mt-3 text-xs text-secondary-400">
                                <span>{{ $discussion->user->name }}</span>
                                <span>{{ $discussion->getTimeAgo() }}</span>
                                <span class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    {{ $discussion->views }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    {{ $discussion->replies_count }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-12 text-center">
                <svg class="w-12 h-12 text-secondary-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/>
                </svg>
                <p class="text-secondary-500">No discussions found</p>
                <a href="{{ route('community.create') }}" class="btn-primary btn-sm mt-4">Start a Discussion</a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $discussions->links() }}
    </div>
</div>
@endsection
