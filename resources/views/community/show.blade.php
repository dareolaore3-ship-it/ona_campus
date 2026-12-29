@extends('layouts.app')
@section('title', $discussion->title . ' · Community')
@php
    $me = auth()->user();
    $isAuthor = $discussion->user_id === $me->id;
    $canModerate = $isAuthor || $me->isSuperAdmin() || ($me->isUniversityAdmin() && $me->university_id && (int) $discussion->university_id === (int) $me->university_id);
    $byId = $discussion->comments->keyBy('id');
@endphp
@section('content')
<div class="mx-auto grid max-w-6xl gap-8 xl:grid-cols-[1fr_17rem]">
    <div class="min-w-0 space-y-6">
        <a href="{{ route('community.index') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink"><x-icon name="arrow-left" class="h-4 w-4" /> Discussions</a>

        <article class="card" aria-labelledby="d-title">
            <div class="card-body space-y-4">
                <div class="flex flex-wrap items-center gap-1.5"><span class="badge-secondary capitalize">{{ $discussion->category }}</span>@if($discussion->isSolved())<span class="badge-success">Solved</span>@endif</div>
                <h1 id="d-title" class="font-display text-2xl font-semibold leading-tight text-ink sm:text-[1.75rem]">{{ $discussion->title }}</h1>
                <p class="text-sm text-ink-muted">{{ $discussion->user?->name }} · <time datetime="{{ $discussion->created_at?->toIso8601String() }}">{{ $discussion->getTimeAgo() }}</time> · {{ number_format((int) $discussion->views) }} views</p>
                <div class="whitespace-pre-line leading-7 text-ink-soft">{{ $discussion->content }}</div>
                @if($discussion->tags)<div class="flex flex-wrap gap-1.5">@foreach($discussion->tags as $tag)<span class="chip">#{{ $tag }}</span>@endforeach</div>@endif
                @include('community.partials.reactions', ['kind' => 'discussion', 'id' => $discussion->id, 'summary' => $reactions['discussion']])
            </div>
            @if($canModerate)
                <div class="flex flex-wrap items-center gap-2 border-t border-line px-5 py-3">
                    <a href="{{ route('community.edit', $discussion) }}" class="btn-ghost btn-sm"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</a>
                    <form method="POST" action="{{ route('community.destroy', $discussion) }}" onsubmit="return confirm('Remove this discussion and its replies?')">@csrf @method('DELETE')<button type="submit" class="btn-ghost btn-sm text-danger-700"><x-icon name="trash-2" class="h-3.5 w-3.5" /> Remove</button></form>
                </div>
            @endif
        </article>

        <section aria-labelledby="replies-h" class="space-y-4">
            <h2 id="replies-h" class="section-title">{{ $discussion->comments->count() }} {{ \Illuminate\Support\Str::plural('reply', $discussion->comments->count()) }}</h2>
            @if($threads->isEmpty())
                <p class="text-sm text-ink-muted">No replies yet.</p>
            @else
                <ol class="card divide-y divide-line" role="list">
                    @foreach($threads as $thread)
                        @php($comment = $thread['comment'])
                        <li id="comment-{{ $comment->id }}" class="px-5 py-4 {{ $comment->is_solution ? 'bg-success-50/60' : '' }}">
                            <div class="flex flex-wrap items-center gap-2 text-sm"><span class="font-medium text-ink">{{ $comment->user?->name }}</span><span class="text-xs text-ink-muted">{{ $comment->getTimeAgo() }}</span>@if($comment->is_solution)<span class="badge-success"><x-icon name="check" class="h-3 w-3" /> Answer</span>@endif</div>
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-ink-soft">{{ $comment->content }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                @include('community.partials.reactions', ['kind' => 'comment', 'id' => $comment->id, 'summary' => $reactions['comments'][$comment->id]])
                                @include('community.partials.reply', ['discussion' => $discussion, 'parent' => $comment])
                            </div>
                            @if($thread['replies']->isNotEmpty())
                                <ul class="mt-3 space-y-3 border-l-2 border-line pl-4" role="list">
                                    @foreach($thread['replies'] as $reply)
                                        <li id="comment-{{ $reply->id }}" class="text-sm">
                                            <span class="font-medium text-ink">{{ $reply->user?->name }}</span> <span class="text-xs text-ink-muted">{{ $reply->getTimeAgo() }}</span>
                                            @if((int) $reply->parent_id !== (int) $comment->id && ($to = $byId->get($reply->parent_id)))<span class="block text-xs text-ink-muted"><x-icon name="corner-down-right" class="inline h-3 w-3" /> in reply to {{ $to->user?->name }}</span>@endif
                                            <p class="mt-1 whitespace-pre-line text-ink-soft">{{ $reply->content }}</p>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                @include('community.partials.reactions', ['kind' => 'comment', 'id' => $reply->id, 'summary' => $reactions['comments'][$reply->id]])
                                                @include('community.partials.reply', ['discussion' => $discussion, 'parent' => $reply])
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if($isAuthor && ! $comment->is_solution && $comment->user_id !== $me->id)
                                <form method="POST" action="{{ route('community.comments.solution', $comment) }}" class="mt-2">@csrf<button type="submit" class="btn-ghost btn-sm">Mark as the answer</button></form>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif

            <form method="POST" action="{{ route('community.comments.store', $discussion) }}" class="fieldset space-y-3">
                @csrf
                <label for="reply" class="form-label">Your reply</label>
                <textarea id="reply" name="content" rows="4" class="form-input" required maxlength="5000">{{ old('content') }}</textarea>
                @error('content')<p class="form-error">{{ $message }}</p>@enderror
                <button type="submit" class="btn-primary">Post reply</button>
            </form>
        </section>
    </div>

    @if($relatedDiscussions->isNotEmpty())
        <aside aria-labelledby="rel-h" class="space-y-3 xl:pt-10">
            <h2 id="rel-h" class="text-sm font-semibold text-ink">More in {{ ucfirst($discussion->category) }}</h2>
            <ul class="space-y-2" role="list">@foreach($relatedDiscussions as $related)<li><a href="{{ route('community.show', $related) }}" class="block rounded-md border border-line bg-white px-3 py-2.5 text-sm text-ink hover:border-primary-300">{{ $related->title }}</a></li>@endforeach</ul>
        </aside>
    @endif
</div>
@endsection
