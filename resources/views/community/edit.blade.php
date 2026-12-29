@extends('layouts.app')
@section('title', 'Edit discussion · ' . institution_name())
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-page-header eyebrow="Community" title="Edit discussion">
        <a href="{{ route('community.show', $discussion) }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> Back to discussion</a>
    </x-page-header>
    <form method="POST" action="{{ route('community.update', $discussion) }}" class="fieldset space-y-5">
        @csrf @method('PUT')
        @include('community.partials.form')
        <div class="flex gap-2 border-t border-line pt-5"><button type="submit" class="btn-primary">Save changes</button><a href="{{ route('community.show', $discussion) }}" class="btn-ghost">Cancel</a></div>
    </form>
</div>
@endsection
