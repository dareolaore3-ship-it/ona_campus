@props(['label', 'value', 'icon' => null, 'hint' => null, 'tone' => 'primary'])
<div {{ $attributes->merge(['class' => 'stat-card']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="stat-label">{{ $label }}</p>
        @if($icon)<span class="stat-icon {{ $tone === 'accent' ? '!bg-accent-50 !text-accent-700' : '' }}"><x-icon :name="$icon" class="h-[18px] w-[18px]" /></span>@endif
    </div>
    <p class="stat-value">{{ $value }}</p>
    @if($hint)<p class="mt-1 text-xs text-ink-muted">{{ $hint }}</p>@endif
</div>
