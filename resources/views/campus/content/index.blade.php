@extends('layouts.app')
@section('title', 'Website content · ' . institution_name())
@section('content')
<x-page-header eyebrow="Public website" title="News, campus life & gallery" subtitle="What you publish here appears on your public site{{ $institution->public_profile_enabled ? '' : ' once you switch it on under Public profile' }}. Only post facts you can stand behind.">
    @if($institution->public_profile_enabled && $institution->slug)<a href="{{ route('institutions.show', $institution->slug) }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="external-link" class="h-4 w-4" /> View public site</a>@endif
</x-page-header>
<div class="grid gap-6 xl:grid-cols-[1fr_26rem]">
    <section aria-labelledby="posts-title">
        <h2 id="posts-title" class="section-title mb-3">Posts</h2>
        @if($posts->isEmpty())
            <x-empty title="Nothing published yet" icon="newspaper" />
        @else
            <ul class="card divide-y divide-line" role="list">@foreach($posts as $post)
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div class="min-w-0"><p class="font-medium text-ink">{{ $post->title }}</p><p class="text-xs text-ink-muted">{{ $post->typeLabel() }} · {{ $post->published_at ? 'Published ' . $post->published_at->format('j M Y') : 'Draft' }} · {{ $post->author?->name }}</p></div>
                    <div class="flex gap-1"><a class="btn-secondary btn-sm" href="{{ route('content.posts.edit', $post) }}">Edit</a>
                        <form method="POST" action="{{ route('content.posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?')">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-danger-700" type="submit">Delete</button></form></div>
                </li>
            @endforeach</ul>
            <div class="mt-4">{{ $posts->links() }}</div>
        @endif

        <h2 class="section-title mb-3 mt-10">Gallery</h2>
        @if($gallery->isEmpty())
            <x-empty title="No photos yet" icon="image" />
        @else
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3" role="list">@foreach($gallery as $img)
                <li class="card overflow-hidden"><img src="{{ $img->imageUrl() }}" alt="{{ $img->title }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
                    <div class="flex items-center justify-between gap-2 p-2.5"><p class="truncate text-xs font-medium text-ink">{{ $img->title }}</p><form method="POST" action="{{ route('content.gallery.destroy', $img) }}">@csrf @method('DELETE')<button class="text-xs text-danger-700 hover:underline" type="submit">Remove</button></form></div></li>
            @endforeach</ul>
        @endif
    </section>
    <aside class="space-y-6">
        <form method="POST" action="{{ route('content.posts.store') }}" enctype="multipart/form-data" class="card">@csrf
            <div class="card-header"><h2 class="card-title">New post</h2></div>
            <div class="card-body space-y-4">@include('campus.content._form')<button class="btn-primary w-full" type="submit">Save post</button></div>
        </form>
        <form method="POST" action="{{ route('content.gallery.store') }}" enctype="multipart/form-data" class="card">@csrf
            <div class="card-header"><h2 class="card-title">Add a photo</h2></div>
            <div class="card-body space-y-3">
                <div><label class="form-label" for="g-t">Title</label><input id="g-t" name="title" class="form-input" required></div>
                <div><label class="form-label" for="g-c">Caption</label><input id="g-c" name="caption" class="form-input"></div>
                <div><label class="form-label" for="g-cr">Credit</label><input id="g-cr" name="credit" class="form-input" placeholder="Photographer and licence"></div>
                <div><label class="form-label" for="g-i">Image</label><input id="g-i" type="file" name="image" accept="image/*" class="form-input !py-1.5" required><p class="form-help">Use photos you own or have permission to publish.</p></div>
                <button class="btn-secondary w-full" type="submit">Upload</button>
            </div>
        </form>
    </aside>
</div>
@endsection
