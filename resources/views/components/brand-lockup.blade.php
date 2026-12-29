@props(['tone' => 'dark', 'subtitle' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <x-application-logo class="h-9 w-9 shrink-0" />
    <span class="flex flex-col leading-tight">
        <span class="text-[15px] font-extrabold tracking-tight {{ $tone === 'light' ? 'text-white' : 'text-secondary-900' }}">{{ brand_name() }}</span>
        @if($subtitle)<span class="text-[11px] {{ $tone === 'light' ? 'text-primary-100' : 'text-secondary-500' }}">{{ $subtitle }}</span>@endif
    </span>
</span>
