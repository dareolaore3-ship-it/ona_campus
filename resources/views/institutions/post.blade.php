@extends('layouts.marketing')
@section('title', $post->title . ' · ' . $institution->name)
@section('meta_description', $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 155))
@include('institutions._chrome')
@section('content')
<article>
    <header class="border-b border-line bg-white">
        <div class="mk-container max-w-3xl py-14 sm:py-20">
            <a href="{{ route($post->type === 'campus_life' ? 'institutions.campus-life' : 'institutions.news', $institution->slug) }}" class="inline-flex items-center gap-1 text-sm font-medium text-ink-muted hover:text-primary-700"><x-icon name="arrow-left" class="h-4 w-4" /> {{ $post->typeLabel() }}</a>
            <h1 class="site-page-title">{{ $post->title }}</h1>
            <p class="mt-5 text-sm text-ink-muted"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('l j F Y') }}</time></p>
        </div>
    </header>
    @if($post->imageUrl())
        <div class="mk-container max-w-5xl pt-10">@include('institutions._figure', ['photo' => ['src' => $post->imageUrl(), 'alt' => $post->title, 'credit' => $post->image_credit], 'class' => 'aspect-[16/9]', 'eager' => true])</div>
    @endif
    <div class="mk-container max-w-3xl py-12">
        @if($post->excerpt)<p class="text-xl leading-8 text-ink">{{ $post->excerpt }}</p>@endif
        <div class="prose-body">@foreach(preg_split('/\R{2,}/', trim($post->body)) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach</div>
    </div>
</article>
@if($more->isNotEmpty())
<section class="border-t border-line bg-paper py-14"><div class="mk-container">
    <h2 class="site-meta">More {{ strtolower($post->typeLabel()) }}</h2>
    <ul class="mt-5 grid gap-8 sm:grid-cols-3" role="list">@foreach($more as $m)<li class="site-card"><p class="text-xs text-ink-muted">{{ $m->published_at->format('j M Y') }}</p><a href="{{ route('institutions.post', [$institution->slug, $m->slug]) }}" class="site-card-title hover:text-primary-700">{{ $m->title }}</a></li>@endforeach</ul>
</div></section>
@endif
@endsection
