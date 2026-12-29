@extends('layouts.app')
@section('title', 'Community · ' . institution_name())
@section('content')
<div class="space-y-8">
    <section class="university-hero motion-enter" aria-labelledby="welcome">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-300">{{ institution_name() }} · Community</p>
        <h1 id="welcome" class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ time_greeting() }}, {{ greeting_name(auth()->user()->name) }}.</h1>
        <p class="mt-2 max-w-2xl text-white/70">Ask questions, share ideas and help others across the institution.</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('community.create') }}" class="btn bg-white text-ink hover:bg-paper"><x-icon name="plus" class="h-4 w-4" /> Start a discussion</a>
            <a href="{{ route('community.index') }}" class="btn border border-white/20 text-white hover:bg-white/10">Browse discussions</a>
            <a href="{{ route('community.my-discussions') }}" class="btn border border-white/20 text-white hover:bg-white/10">Mine ({{ $mine }})</a>
        </div>
    </section>

    <section class="card" aria-labelledby="latest-h">
        <div class="card-header"><h2 id="latest-h" class="card-title">Latest discussions</h2><a href="{{ route('community.index') }}" class="link text-sm">See all</a></div>
        @if($discussions->isEmpty())
            <div class="card-body"><x-empty title="It is quiet here" icon="messages-square"><a href="{{ route('community.create') }}" class="link">Start the first discussion.</a></x-empty></div>
        @else
            <ul class="divide-y divide-line" role="list">@foreach($discussions as $discussion)@include('community.partials.row')@endforeach</ul>
        @endif
    </section>
</div>
@endsection
