@props(['title', 'icon' => 'compass'])
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <span class="campus-empty-icon"><x-icon :name="$icon" /></span>
    <p class="font-semibold text-ink">{{ $title }}</p>
    @if(trim($slot))<div class="mt-1 max-w-md text-sm text-ink-muted">{{ $slot }}</div>@endif
</div>
