@props(['session' => null, 'semester' => null, 'status' => null])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2 text-sm']) }}>
    @if($session)<span class="badge-info"><span aria-hidden="true">▣</span> {{ $session }}</span>@endif
    @if($semester)<span class="badge-secondary"><span aria-hidden="true">◷</span> {{ $semester }}</span>@endif
    @if($status)<span class="badge-success"><span aria-hidden="true">✓</span> {{ $status }}</span>@endif
</div>
