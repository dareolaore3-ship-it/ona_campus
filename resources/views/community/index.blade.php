@extends('layouts.app')
@section('title', 'Community · ' . institution_name())
@php $filtered = collect(request()->only(['search', 'category', 'sort']))->filter()->isNotEmpty(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Community" title="Discussions" :subtitle="'Questions, ideas and help from people at ' . institution_name() . '. Be kind; moderators can remove posts.'">
        <a href="{{ route('community.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New discussion</a>
        <a href="{{ route('community.my-discussions') }}" class="btn-secondary">Mine</a>
    </x-page-header>

    <form method="GET" action="{{ route('community.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_1fr_auto] lg:items-end" role="search" aria-label="Filter discussions">
        <div><label for="search" class="form-label">Search</label><input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Title or text" class="form-input"></div>
        <div><label for="category" class="form-label">Category</label><select id="category" name="category" class="form-input"><option value="">All</option>@foreach($categories as $cat)<option value="{{ $cat }}" @selected(request('category') == $cat)>{{ ucfirst($cat) }}</option>@endforeach</select></div>
        <div><label for="sort" class="form-label">Sort by</label><select id="sort" name="sort" class="form-input"><option value="latest" @selected(request('sort', 'latest') == 'latest')>Newest</option><option value="popular" @selected(request('sort') == 'popular')>Most viewed</option><option value="most_replied" @selected(request('sort') == 'most_replied')>Most replies</option></select></div>
        <div class="flex gap-2"><button type="submit" class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Apply</button>@if($filtered)<a href="{{ route('community.index') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    <div class="grid gap-6 xl:grid-cols-[1fr_16rem]">
        <div class="space-y-6">
            @if($pinnedDiscussions->isNotEmpty() && ! $filtered)
                <section class="card" aria-labelledby="pinned-h"><h2 id="pinned-h" class="sr-only">Pinned</h2><ul class="divide-y divide-line" role="list">@foreach($pinnedDiscussions as $discussion)@include('community.partials.row', ['pinned' => true])@endforeach</ul></section>
            @endif
            @if($discussions->isEmpty())
                <x-empty :title="$filtered ? 'No discussions match' : 'No discussions yet'" icon="messages-square">@if($filtered)Try other words or clear the filters.@else <a href="{{ route('community.create') }}" class="link">Start the first one.</a>@endif</x-empty>
            @else
                <section class="card" aria-label="Discussions"><ul class="divide-y divide-line" role="list">@foreach($discussions as $discussion)@include('community.partials.row')@endforeach</ul></section>
                {{ $discussions->links() }}
            @endif
        </div>
        @if(!empty($popularTags) && count($popularTags))
            <aside aria-labelledby="tags-h" class="space-y-3">
                <h2 id="tags-h" class="text-sm font-semibold text-ink">Popular tags</h2>
                <div class="flex flex-wrap gap-1.5">@foreach($popularTags as $tag)<span class="chip">#{{ $tag }}</span>@endforeach</div>
            </aside>
        @endif
    </div>
</div>
@endsection
