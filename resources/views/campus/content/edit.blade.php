@extends('layouts.app')
@section('title', 'Edit post · ' . institution_name())
@section('content')
<x-page-header eyebrow="Public website" title="Edit post"><a href="{{ route('content.index') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> Back</a></x-page-header>
<form method="POST" action="{{ route('content.posts.update', $post) }}" enctype="multipart/form-data" class="card max-w-3xl">@csrf @method('PUT')
    <div class="card-body space-y-4">@include('campus.content._form', ['post' => $post])</div>
    <div class="border-t border-line px-5 py-4"><button class="btn-primary" type="submit">Save changes</button></div>
</form>
@endsection
