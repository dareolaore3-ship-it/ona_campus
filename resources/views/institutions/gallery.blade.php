@extends('layouts.marketing')
@section('title', 'Gallery · ' . $institution->name)
@include('institutions._chrome')
@section('content')
@include('institutions._head', ['eyebrow' => 'Gallery', 'title' => 'Photographs', 'lead' => $photos->first()['own'] ?? false ? 'Photographs published by ' . $institution->name . '.' : 'The institution has not published its own photographs yet. These credited, illustrative photographs show Nigerian campus life and are not of this institution.'])
<section class="mk-section pt-12"><div class="mk-container">
    <ul class="columns-1 gap-4 sm:columns-2 lg:columns-3" role="list">
        @foreach($photos as $photo)
            <li class="mb-4 break-inside-avoid">
                <figure>
                    <div class="site-figure"><img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" loading="lazy" decoding="async" class="!h-auto"></div>
                    @if($photo['title'] || $photo['credit'])<figcaption class="mt-2 text-sm text-ink-soft">@if($photo['title'])<span class="font-medium text-ink">{{ $photo['title'] }}</span>@endif @if($photo['caption']) · {{ $photo['caption'] }}@endif @if($photo['credit'])<span class="block text-xs text-ink-muted">{{ $photo['credit'] }}</span>@endif</figcaption>@endif
                </figure>
            </li>
        @endforeach
    </ul>
</div></section>
@endsection
