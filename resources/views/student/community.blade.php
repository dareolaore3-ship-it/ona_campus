@extends('layouts.app')
@section('title', 'Community · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Community" title="Discussions" subtitle="Questions and help from students and staff at your institution.">
        <a href="{{ route('community.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New discussion</a>
        <a href="{{ route('community.index') }}" class="btn-secondary">Search all</a>
    </x-page-header>
    <nav aria-label="Categories" class="flex flex-wrap gap-1.5">@foreach($categories as $cat)<a href="{{ route('community.index', ['category' => $cat]) }}" class="chip capitalize hover:border-primary-300">{{ $cat }}</a>@endforeach</nav>
    @if($discussions->isEmpty())
        <x-empty title="No discussions yet" icon="messages-square"><a href="{{ route('community.create') }}" class="link">Start the first one.</a></x-empty>
    @else
        <section class="card" aria-label="Discussions"><ul class="divide-y divide-line" role="list">@foreach($discussions as $discussion)@include('community.partials.row')@endforeach</ul></section>
        {{ $discussions->links() }}
    @endif
</div>
@endsection
