@extends('layouts.app')
@section('title', 'New discussion · ' . institution_name())
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-page-header eyebrow="Community" title="Start a discussion">
        <a href="{{ route('community.index') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> Discussions</a>
    </x-page-header>
    <form method="POST" action="{{ route('community.store') }}" class="fieldset space-y-5">
        @csrf
        @include('community.partials.form', ['discussion' => null])
        <div class="flex gap-2 border-t border-line pt-5"><button type="submit" class="btn-primary"><x-icon name="send" class="h-4 w-4" /> Post discussion</button><a href="{{ route('community.index') }}" class="btn-ghost">Cancel</a></div>
    </form>
</div>
@endsection
