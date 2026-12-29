@php $catTone = ['academic' => 'info', 'administrative' => 'warning', 'social' => 'success', 'career' => 'accent', 'help' => 'danger'][$discussion->category] ?? 'secondary'; @endphp
<li class="relative flex gap-4 px-5 py-4 transition-colors hover:bg-primary-50/40">
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-paper font-display text-sm font-semibold text-ink-soft" aria-hidden="true">{{ strtoupper(mb_substr($discussion->user?->name ?? '?', 0, 1)) }}</span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-1.5">
            @if(!empty($pinned))<span class="badge-accent"><x-icon name="pin" class="h-3 w-3" /> Pinned</span>@endif
            <span class="badge-{{ $catTone }} capitalize">{{ $discussion->category }}</span>
            @if($discussion->isSolved())<span class="badge-success">Solved</span>@endif
        </div>
        <a href="{{ route('community.show', $discussion) }}" class="mt-1 block font-medium text-ink after:absolute after:inset-0 hover:underline">{{ $discussion->title }}</a>
        <p class="mt-1 line-clamp-2 text-sm text-ink-muted">{{ $discussion->getExcerpt(160) }}</p>
        <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
            <span>{{ $discussion->user?->name }}</span><span>{{ $discussion->getTimeAgo() }}</span>
            <span class="inline-flex items-center gap-1"><x-icon name="message-square" class="h-3.5 w-3.5" />{{ number_format((int) $discussion->replies_count) }} <span class="sr-only">replies</span></span>
            <span class="inline-flex items-center gap-1"><x-icon name="eye" class="h-3.5 w-3.5" />{{ number_format((int) $discussion->views) }} <span class="sr-only">views</span></span>
        </p>
    </div>
</li>
