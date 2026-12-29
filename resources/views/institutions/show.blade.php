@extends('layouts.marketing')
@section('title', $institution->name . ' — ' . brand_name())
@section('meta_description', $institution->tagline ?: ($institution->typeLabel() . ' on ' . brand_name()))
@include('institutions._chrome')

@section('content')
@php($school = $institution->isSchool())
@php($hero = $photos->first())
{{-- Hero: the institution's own photo when it has one, otherwise a credited illustrative photo. --}}
<section class="site-hero" aria-labelledby="inst-title">
    <img src="{{ $hero['src'] }}" alt="" class="site-hero-img" fetchpriority="high">
    <div class="site-hero-shade" aria-hidden="true"></div>
    <div class="mk-container grid gap-10 py-20 sm:py-28 lg:grid-cols-[1.25fr_.75fr] lg:items-end">
        <div class="motion-stagger max-w-3xl">
            <p class="mk-eyebrow-light">{{ collect([$institution->typeLabel(), collect([$institution->city, $institution->state])->filter()->join(', ')])->filter()->join(' · ') }}</p>
            <h1 id="inst-title" class="mt-6 text-balance font-display text-[2.6rem] font-semibold leading-[1.02] sm:text-6xl lg:text-[4.25rem]" style="letter-spacing:-.04em">{{ $institution->name }}</h1>
            @if($institution->tagline)<p class="mt-6 max-w-2xl text-lg leading-8 text-slate-200">{{ $institution->tagline }}</p>@endif
            <div class="mt-9 flex flex-wrap gap-3">
                @if($admissionsOpen)
                    <a href="{{ route('institutions.apply', $institution->slug) }}" class="btn-accent btn-lg w-full sm:w-auto">Apply for admission <x-icon name="arrow-right" class="h-4 w-4" /></a>
                @endif
                <a href="{{ route('institutions.academics', $institution->slug) }}" class="{{ $admissionsOpen ? 'btn-outline-light' : 'btn-light' }} btn-lg w-full sm:w-auto">Explore {{ $school ? 'classes & subjects' : 'programmes' }}</a>
                <a href="{{ route('login') }}" class="btn-outline-light btn-lg w-full sm:w-auto">Portal sign in</a>
            </div>
        </div>
        <aside class="reveal rounded-[var(--ona-radius-lg)] border border-white/15 bg-navy-950/70 p-6 backdrop-blur" aria-label="Admissions status">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-accent-200">Admissions</p>
            @if($admissionsOpen)
                <p class="mt-2 font-display text-2xl font-semibold">Applications are open</p>
                <p class="mt-2 text-sm text-slate-300">{{ $programmes->where('admissions_open', true)->count() }} {{ \Illuminate\Support\Str::plural('programme', $programmes->where('admissions_open', true)->count()) }} accepting applications online.</p>
            @else
                <p class="mt-2 font-display text-2xl font-semibold">Online applications are closed</p>
                <p class="mt-2 text-sm text-slate-300">Send an enquiry and the admissions office will reply.</p>
            @endif
            <div class="my-5 h-px bg-white/15"></div>
            <a href="{{ route('admissions.track') }}" class="flex items-center justify-between text-sm font-medium text-white hover:text-accent-200">Track an application <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </aside>
    </div>
    @unless($hero['own'])<p class="mk-container pb-3 text-right text-[10px] text-white/60">{{ $hero['credit'] }}</p>@endunless
</section>

{{-- At a glance: only counts of records that exist. --}}
@php($glance = collect([
    [$faculties->count(), \Illuminate\Support\Str::plural($school ? 'section' : 'faculty', $faculties->count())],
    [$departments->count(), \Illuminate\Support\Str::plural($school ? 'class group' : 'department', $departments->count())],
    [$programmes->count(), \Illuminate\Support\Str::plural($school ? 'class' : 'programme', $programmes->count())],
])->filter(fn ($g) => $g[0] > 0))
@if($glance->isNotEmpty())
<section aria-label="At a glance" class="border-b border-line bg-white">
    <div class="mk-container flex flex-wrap gap-x-12 gap-y-4 py-7">
        @foreach($glance as [$n, $label])<p class="flex items-baseline gap-2"><span class="font-display text-3xl font-semibold tabular-nums text-ink">{{ $n }}</span><span class="text-sm text-ink-muted">{{ $label }} listed on this site</span></p>@endforeach
    </div>
</section>
@endif

@if($institution->description)
<section class="mk-section">
    <div class="mk-container grid gap-12 lg:grid-cols-[1fr_1fr] lg:items-center">
        <div class="reveal">
            <p class="mk-eyebrow">About</p>
            <h2 class="mk-h2 mt-4">{{ $institution->code ? 'About ' . $institution->code : 'About us' }}</h2>
            <p class="mt-6 whitespace-pre-line text-[1.0625rem] leading-8 text-ink-soft">{{ $institution->description }}</p>
            <a href="{{ route('institutions.academics', $institution->slug) }}" class="link mt-6 inline-flex text-sm">Faculties, departments and courses</a>
        </div>
        @include('institutions._figure', ['photo' => $photos->get(1) ?? $photos->first(), 'class' => 'aspect-[4/3] reveal'])
    </div>
</section>
@endif

@if($programmes->isNotEmpty())
<section class="mk-section border-y border-line bg-white">
    <div class="mk-container">
        <div class="flex flex-wrap items-end justify-between gap-6"><div><p class="mk-eyebrow">Study with us</p><h2 class="mk-h2 mt-4">{{ $school ? 'Classes and subjects' : 'Programmes' }}</h2></div><a href="{{ route('institutions.programmes', $institution->slug) }}" class="btn-secondary">All {{ $programmes->count() }} <x-icon name="arrow-right" class="h-4 w-4" /></a></div>
        <ul class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach($programmes->take(6) as $programme)
                <li class="site-card reveal">
                    <div class="flex items-center justify-between gap-3"><span class="mk-index">{{ $programme->code }}</span>@if($programme->admissions_open && $admissionsOpen)<span class="badge-accent">Admitting</span>@endif</div>
                    <h3 class="site-card-title">{{ $programme->name }}</h3>
                    <p class="mt-1 text-sm text-ink-muted">{{ collect([$programme->award, $programme->duration_years ? $programme->duration_years . ' ' . \Illuminate\Support\Str::plural('year', $programme->duration_years) : null, $programme->department?->name])->filter()->join(' · ') }}</p>
                    @if($programme->description)<p class="mt-3 text-sm leading-6 text-ink-soft">{{ \Illuminate\Support\Str::limit($programme->description, 150) }}</p>@endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

@if($posts->isNotEmpty() || $news->isNotEmpty())
<section class="mk-section">
    <div class="mk-container">
        <div class="flex flex-wrap items-end justify-between gap-6"><div><p class="mk-eyebrow">Newsroom</p><h2 class="mk-h2 mt-4">Latest news</h2></div><a href="{{ route('institutions.news', $institution->slug) }}" class="btn-secondary">All news <x-icon name="arrow-right" class="h-4 w-4" /></a></div>
        <div class="mt-10 grid gap-10 lg:grid-cols-3">
            @foreach($posts as $post)
                <article class="reveal">
                    @if($post->imageUrl())<a href="{{ route('institutions.post', [$institution->slug, $post->slug]) }}" class="mb-5 block">@include('institutions._figure', ['photo' => ['src' => $post->imageUrl(), 'alt' => '', 'credit' => $post->image_credit], 'class' => 'aspect-[16/10]'])</a>@endif
                    <p class="site-meta"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time></p>
                    <h3 class="site-card-title"><a href="{{ route('institutions.post', [$institution->slug, $post->slug]) }}" class="hover:text-primary-700">{{ $post->title }}</a></h3>
                    <p class="mt-2 text-sm leading-6 text-ink-soft">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 160) }}</p>
                </article>
            @endforeach
            @if($news->isNotEmpty())
                <div class="{{ $posts->isEmpty() ? 'lg:col-span-3' : '' }}">
                    <p class="site-meta">Public announcements</p>
                    <ul class="mt-3 divide-y divide-line border-y border-line" role="list">
                        @foreach($news as $item)<li class="py-4"><p class="text-xs text-ink-muted">{{ ($item->publish_at ?? $item->created_at)->format('j M Y') }}</p><p class="mt-1 font-medium text-ink">{{ $item->title }}</p></li>@endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</section>
@endif

<section class="mk-section border-t border-line bg-white">
    <div class="mk-container grid gap-12 lg:grid-cols-2">
        <div>
            <p class="mk-eyebrow">On campus</p>
            <h2 class="mk-h2 mt-4">Upcoming events</h2>
            <div class="mt-8 space-y-3">
                @forelse($events as $event)
                    <article class="reveal flex gap-5 border-b border-line pb-4">
                        <div class="site-date" aria-hidden="true"><span class="site-date-m">{{ $event->starts_at->format('M') }}</span><span class="site-date-d">{{ $event->starts_at->format('d') }}</span></div>
                        <div><h3 class="font-semibold text-ink">{{ $event->title }}</h3><p class="mt-1 text-sm text-ink-muted"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('l j F Y, g:i a') }}</time>@if($event->venue) · {{ $event->venue }}@endif</p></div>
                    </article>
                @empty
                    <p class="text-sm text-ink-muted">No public events are scheduled right now.</p>
                @endforelse
            </div>
            <a href="{{ route('institutions.events', $institution->slug) }}" class="link mt-6 inline-flex text-sm">All events</a>
        </div>
        <div>
            <p class="mk-eyebrow">Calendar</p>
            <h2 class="mk-h2 mt-4">Key dates</h2>
            @if($calendar->isNotEmpty())
                <ul class="mt-8 space-y-3" role="list">@foreach($calendar as $date)<li class="flex items-baseline justify-between gap-4 border-b border-line pb-3 text-sm"><span class="font-medium text-ink">{{ $date->title }}</span><time class="shrink-0 tabular-nums text-ink-muted" datetime="{{ $date->starts_on->toDateString() }}">{{ $date->starts_on->format('j M Y') }}@if($date->ends_on) – {{ $date->ends_on->format('j M') }}@endif</time></li>@endforeach</ul>
            @else
                <p class="mt-8 text-sm text-ink-muted">Public dates will appear here once the academic calendar is published.</p>
            @endif
        </div>
    </div>
</section>

{{-- Campus life: stories and photographs. --}}
<section class="mk-section">
    <div class="mk-container">
        <div class="flex flex-wrap items-end justify-between gap-6"><div><p class="mk-eyebrow">Campus life</p><h2 class="mk-h2 mt-4">Life on campus</h2></div><a href="{{ route('institutions.gallery', $institution->slug) }}" class="btn-secondary">Gallery <x-icon name="arrow-right" class="h-4 w-4" /></a></div>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($photos->take(4) as $i => $photo)
                @include('institutions._figure', ['photo' => $photo, 'class' => ($i === 0 ? 'sm:col-span-2 sm:row-span-2 aspect-[4/3] sm:aspect-auto sm:min-h-[22rem]' : 'aspect-[4/3]') . ' reveal'])
            @endforeach
        </div>
        @if($stories->isNotEmpty())
            <ul class="mt-10 grid gap-x-10 gap-y-6 sm:grid-cols-3" role="list">
                @foreach($stories as $story)<li class="site-card"><p class="site-meta">{{ $story->published_at->format('j M Y') }}</p><a href="{{ route('institutions.post', [$institution->slug, $story->slug]) }}" class="site-card-title hover:text-primary-700">{{ $story->title }}</a></li>@endforeach
            </ul>
        @endif
        @if($alumniCount > 0)
            <a href="{{ route('institutions.alumni', $institution->slug) }}" class="mt-12 flex items-center justify-between border-y border-line py-6 hover:text-primary-700"><span><span class="site-meta">Alumni</span><span class="mt-1 block font-display text-xl font-semibold">Meet graduates who chose to be listed</span></span><x-icon name="arrow-right" class="h-5 w-5" /></a>
        @endif
    </div>
</section>

<section id="contact" class="mk-section border-t border-line bg-white" aria-labelledby="contact-heading">
    <div class="mk-container grid gap-12 lg:grid-cols-[.8fr_1.2fr]">
        <div>
            <p class="mk-eyebrow">Get in touch</p>
            <h2 id="contact-heading" class="mk-h2 mt-4">Questions about admissions, fees or visits?</h2>
            <p class="mt-5 text-ink-muted">Your message goes to the institution's enquiries desk and is answered by email.</p>
        </div>
        @include('institutions._enquiry-form')
    </div>
</section>
@endsection
