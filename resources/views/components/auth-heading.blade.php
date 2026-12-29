@props(['eyebrow' => null, 'title', 'lead' => null])
<header class="mb-8">
    @if($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
    <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-ink sm:text-[2.125rem]">{{ $title }}</h1>
    @if($lead)<p class="mt-3 text-sm leading-6 text-ink-muted">{{ $lead }}</p>@endif
    {{ $slot }}
</header>
