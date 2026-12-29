@props(['title', 'subtitle' => null, 'eyebrow' => null])
<header class="page-header motion-enter">
    <div class="min-w-0">
        @if($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="page-title">{{ $title }}</h1>
        @if($subtitle)<p class="page-subtitle">{{ $subtitle }}</p>@endif
    </div>
    @if(trim($slot))<div class="page-actions">{{ $slot }}</div>@endif
</header>
