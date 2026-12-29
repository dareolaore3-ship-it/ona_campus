@props(['tone' => 'dark', 'subtitle' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <x-application-logo class="h-8 w-8 shrink-0" />
    <span class="flex flex-col leading-tight">
        <span class="font-display text-[16px] font-bold tracking-tight {{ $tone === 'light' ? 'text-white' : 'text-ink' }}">{{ brand_name() }}</span>
        @if($subtitle)<span class="text-[11px] {{ $tone === 'light' ? 'text-slate-300' : 'text-ink-muted' }}">{{ $subtitle }}</span>@endif
    </span>
</span>
