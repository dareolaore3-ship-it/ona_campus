{{-- Reaction buttons for a discussion or reply. Expects $kind ('discussion'|'comment'), $id, $summary (counts + mine). Works without JavaScript. --}}
<div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Reactions">
    @foreach(\App\Models\Reaction::TYPES as $type => [$label, $icon])
        @php($count = $summary['counts'][$type] ?? 0)
        @php($on = in_array($type, $summary['mine'] ?? [], true))
        <form method="POST" action="{{ route('community.reactions.toggle') }}">
            @csrf
            <input type="hidden" name="reactable_type" value="{{ $kind }}"><input type="hidden" name="reactable_id" value="{{ $id }}"><input type="hidden" name="type" value="{{ $type }}">
            <button type="submit" aria-pressed="{{ $on ? 'true' : 'false' }}" aria-label="{{ $label }}{{ $on ? ' (you reacted)' : '' }}, {{ $count }} {{ \Illuminate\Support\Str::plural('reaction', $count) }}"
                class="btn-sm inline-flex items-center gap-1 rounded-full border px-2.5 {{ $on ? 'border-primary-300 bg-primary-50 text-primary-800' : 'border-line bg-white text-ink-soft hover:border-primary-300' }}">
                <x-icon :name="$icon" class="h-3.5 w-3.5" /><span class="text-xs">{{ $label }}</span>@if($count)<span class="text-xs tabular-nums">{{ $count }}</span>@endif
            </button>
        </form>
    @endforeach
</div>
