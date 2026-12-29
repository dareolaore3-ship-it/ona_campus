@extends('layouts.marketing')
@section('title', 'News · ' . $institution->name)
@include('institutions._chrome')
@section('content')
@include('institutions._head', ['eyebrow' => 'Newsroom', 'title' => 'News and announcements', 'lead' => 'Stories and public notices published by ' . $institution->name . '.'])
<section class="mk-section pt-12">
    <div class="mk-container grid gap-14 lg:grid-cols-[1fr_20rem]">
        <div>
            @if($posts->isEmpty())
                <x-empty title="No news stories yet" icon="newspaper">Published stories appear here.</x-empty>
            @else
                <div class="grid gap-x-10 gap-y-12 sm:grid-cols-2">
                    @foreach($posts as $i => $post)
                        <article class="{{ $i === 0 && $posts->currentPage() === 1 ? 'sm:col-span-2' : '' }}">
                            @if($post->imageUrl())<a href="{{ route('institutions.post', [$institution->slug, $post->slug]) }}" class="mb-5 block" tabindex="-1" aria-hidden="true">@include('institutions._figure', ['photo' => ['src' => $post->imageUrl(), 'alt' => '', 'credit' => $post->image_credit], 'class' => $i === 0 ? 'aspect-[21/9]' : 'aspect-[16/10]'])</a>@endif
                            <p class="site-meta"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time></p>
                            <h2 class="{{ $i === 0 && $posts->currentPage() === 1 ? 'mk-h2 mt-2' : 'site-card-title' }}"><a href="{{ route('institutions.post', [$institution->slug, $post->slug]) }}" class="hover:text-primary-700">{{ $post->title }}</a></h2>
                            <p class="mt-3 leading-7 text-ink-soft">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 200) }}</p>
                        </article>
                    @endforeach
                </div>
                <div class="mt-12">{{ $posts->links() }}</div>
            @endif
        </div>
        <aside aria-labelledby="ann-h">
            <h2 id="ann-h" class="site-meta">Public announcements</h2>
            @forelse($announcements as $a)
                <article class="border-b border-line py-4"><p class="text-xs text-ink-muted">{{ ($a->publish_at ?? $a->created_at)->format('j M Y') }}</p><h3 class="mt-1 font-semibold text-ink">{{ $a->title }}</h3><p class="mt-1 text-sm leading-6 text-ink-soft">{{ \Illuminate\Support\Str::limit(strip_tags($a->content), 180) }}</p></article>
            @empty
                <p class="mt-3 text-sm text-ink-muted">No public announcements.</p>
            @endforelse
        </aside>
    </div>
</section>
@endsection
