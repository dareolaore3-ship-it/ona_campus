@extends('layouts.marketing')
@section('title', 'Campus life · ' . $institution->name)
@include('institutions._chrome')
@section('content')
@include('institutions._head', ['eyebrow' => 'Campus life', 'title' => 'Life on campus', 'lead' => 'Clubs, worship, sport, accommodation and the everyday life of students at ' . $institution->name . '.', 'photo' => $photos->first()])
<section class="mk-section pt-12"><div class="mk-container">
    @if($hostels > 0 || $libraryTitles > 0)
        <div class="mb-12 flex flex-wrap gap-x-12 gap-y-4 border-b border-line pb-8">
            @if($hostels > 0)<p><span class="font-display text-3xl font-semibold tabular-nums text-ink">{{ $hostels }}</span> <span class="text-sm text-ink-muted">{{ \Illuminate\Support\Str::plural('hall of residence', $hostels) }} managed on the portal</span></p>@endif
            @if($libraryTitles > 0)<p><span class="font-display text-3xl font-semibold tabular-nums text-ink">{{ number_format($libraryTitles) }}</span> <span class="text-sm text-ink-muted">library {{ \Illuminate\Support\Str::plural('title', $libraryTitles) }} in the online catalogue</span></p>@endif
        </div>
    @endif
    @if($stories->isEmpty())
        <x-empty title="Campus stories are on their way" icon="sparkles">Stories about clubs, sport and student life appear here when the institution publishes them.</x-empty>
    @else
        <div class="grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($stories as $story)
                <article>
                    @if($story->imageUrl())<a href="{{ route('institutions.post', [$institution->slug, $story->slug]) }}" class="mb-5 block" tabindex="-1" aria-hidden="true">@include('institutions._figure', ['photo' => ['src' => $story->imageUrl(), 'alt' => '', 'credit' => $story->image_credit], 'class' => 'aspect-[4/3]'])</a>@endif
                    <p class="site-meta">{{ $story->published_at->format('j F Y') }}</p>
                    <h2 class="site-card-title"><a href="{{ route('institutions.post', [$institution->slug, $story->slug]) }}" class="hover:text-primary-700">{{ $story->title }}</a></h2>
                    <p class="mt-2 text-sm leading-6 text-ink-soft">{{ $story->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($story->body), 150) }}</p>
                </article>
            @endforeach
        </div>
    @endif
    <div class="mt-16 grid gap-4 sm:grid-cols-3">@foreach($photos->slice(1, 3) as $photo)@include('institutions._figure', ['photo' => $photo, 'class' => 'aspect-[4/3]'])@endforeach</div>
    <a href="{{ route('institutions.gallery', $institution->slug) }}" class="link mt-6 inline-flex text-sm">Open the gallery</a>
</div></section>
@endsection
