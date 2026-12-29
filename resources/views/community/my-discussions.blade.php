@extends('layouts.app')
@section('title', 'My discussions · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Community" title="My discussions" subtitle="Discussions you started, newest first.">
        <a href="{{ route('community.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New discussion</a>
        <a href="{{ route('community.index') }}" class="btn-secondary">All discussions</a>
    </x-page-header>
    @if($discussions->isEmpty())
        <x-empty title="You have not started any discussions" icon="messages-square"><a href="{{ route('community.create') }}" class="link">Ask a question</a> or share something useful.</x-empty>
    @else
        <section class="card" aria-label="My discussions"><ul class="divide-y divide-line" role="list">@foreach($discussions as $discussion)@include('community.partials.row')@endforeach</ul></section>
        {{ $discussions->links() }}
    @endif
</div>
@endsection
