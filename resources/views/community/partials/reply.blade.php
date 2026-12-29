{{-- Inline reply form for a reply (any depth). Expects $discussion and $parent. --}}
<div x-data="{ open: false }" class="w-full sm:w-auto">
    <button type="button" class="btn-ghost btn-sm" @click="open = !open" :aria-expanded="open" aria-controls="reply-form-{{ $parent->id }}"><x-icon name="reply" class="h-3.5 w-3.5" /> Reply</button>
    <form x-cloak x-show="open" id="reply-form-{{ $parent->id }}" method="POST" action="{{ route('community.comments.store', $discussion) }}" class="mt-2 space-y-2">
        @csrf
        <input type="hidden" name="parent_id" value="{{ $parent->id }}">
        <label for="reply-{{ $parent->id }}" class="sr-only">Reply to {{ $parent->user?->name }}</label>
        <textarea id="reply-{{ $parent->id }}" name="content" rows="2" class="form-input" required maxlength="5000" placeholder="Reply to {{ $parent->user?->name }}"></textarea>
        <button type="submit" class="btn-primary btn-sm">Post reply</button>
    </form>
</div>
