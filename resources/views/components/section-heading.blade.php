@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-end']) }}>
    <div><h2 class="font-display text-lg font-bold text-text-primary">{{ $title }}</h2>@if($description)<p class="mt-1 text-sm text-text-secondary">{{ $description }}</p>@endif</div>
    @if($slot->isNotEmpty())<div class="shrink-0">{{ $slot }}</div>@endif
</div>
