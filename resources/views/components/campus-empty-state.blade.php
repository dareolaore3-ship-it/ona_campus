@props(['title' => 'Nothing here yet', 'description' => null, 'action' => null, 'icon' => 'book'])

<div {{ $attributes->merge(['class' => 'empty-state motion-enter']) }}>
    <div class="campus-empty-icon" aria-hidden="true">
        @if($icon === 'calendar')
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8 2v4m8-4v4M3.5 9.5h17M5 4.5h14a1.5 1.5 0 011.5 1.5v13A1.5 1.5 0 0119 20.5H5A1.5 1.5 0 013.5 19V6A1.5 1.5 0 015 4.5z"/></svg>
        @elseif($icon === 'bell')
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 01-6 0v-1"/></svg>
        @elseif($icon === 'users')
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm9 10v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8"/></svg>
        @else
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 19.5A2.5 2.5 0 016.5 17H20M4 19.5A2.5 2.5 0 016.5 22H20V2H6.5A2.5 2.5 0 004 4.5v15zM8 6h8M8 10h8M8 14h5"/></svg>
        @endif
    </div>
    <h2 class="font-display text-base font-bold text-text-primary">{{ $title }}</h2>
    @if($description)<p class="mt-1 max-w-md text-sm leading-6 text-text-secondary">{{ $description }}</p>@endif
    @if($action)<div class="mt-5">{{ $action }}</div>@endif
</div>
