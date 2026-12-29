@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'session' => null,
    'semester' => null,
    'role' => null,
])

<section {{ $attributes->merge(['class' => 'university-hero motion-enter mb-7']) }}>
    <div class="relative z-10 grid gap-8 lg:grid-cols-[minmax(0,1fr)_16rem] lg:items-end">
        <div class="max-w-3xl">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-primary-200">{{ $eyebrow }}</p>
        <h1 class="mt-3 text-balance font-display text-2xl font-extrabold tracking-tight sm:text-3xl lg:text-4xl">{{ $title }}</h1>
        @if($description)<p class="mt-3 max-w-2xl text-sm leading-6 text-primary-100 sm:text-base">{{ $description }}</p>@endif

        @if($session || $semester || $role)
            <div class="mt-5 flex flex-wrap gap-2">
                @if($session)<span class="academic-context"><span aria-hidden="true">▣</span> {{ $session }}</span>@endif
                @if($semester)<span class="academic-context"><span aria-hidden="true">◷</span> {{ $semester }}</span>@endif
                @if($role)<span class="academic-context"><span aria-hidden="true">◆</span> {{ $role }}</span>@endif
            </div>
        @endif

        @if($slot->isNotEmpty())<div class="page-actions relative z-10 mt-6">{{ $slot }}</div>@endif
        </div>
        <aside class="hidden border-l border-white/20 pl-5 text-sm text-primary-100 lg:block" aria-label="Workspace summary">
            <p class="text-[10px] font-bold uppercase tracking-[.18em] text-primary-200">Workspace</p>
            <p class="mt-2 leading-6">Use the navigation to review records, complete tasks, and stay current with your academic community.</p>
        </aside>
    </div>
    <div class="hero-architecture" aria-hidden="true"></div>
</section>
