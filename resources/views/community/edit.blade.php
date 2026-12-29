@extends('layouts.app')
@section('title', 'Edit Discussion · ' . institution_name())
@section('content')
<div class="max-w-3xl mx-auto"><div class="page-header"><h1 class="page-title">Edit Discussion</h1></div><div class="card p-6"><form method="POST" action="{{ route('community.update', $discussion) }}" class="space-y-4">@csrf @method('PUT')
<input name="title" value="{{ old('title', $discussion->title) }}" class="form-input w-full" required>
<select name="category" class="form-input w-full">@foreach($categories as $category)<option value="{{ $category }}" @selected($discussion->category === $category)>{{ ucfirst($category) }}</option>@endforeach</select>
<input name="tags" value="{{ old('tags', is_array($discussion->tags) ? implode(', ', $discussion->tags) : $discussion->tags) }}" class="form-input w-full">
<textarea name="content" rows="8" class="form-input w-full" required>{{ old('content', $discussion->content) }}</textarea><button class="btn-primary">Save changes</button></form></div></div>
@endsection
