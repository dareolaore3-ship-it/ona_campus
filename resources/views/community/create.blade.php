@extends('layouts.app')

@section('title', 'New Discussion · ' . institution_name())

@section('content')
<div class="animate-fade-in max-w-3xl mx-auto">
    <div class="page-header">
        <h1 class="page-title">Start a New Discussion</h1>
        <p class="page-subtitle">Share your thoughts with the community</p>
    </div>

    <div class="card p-6">
        <form method="POST" action="{{ route('community.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="title" class="form-label">Title</label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" class="form-input @error('title') border-danger-500 @enderror" placeholder="What's on your mind?" required>
                @error('title')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="category" class="form-label">Category</label>
                <select name="category" id="category" class="form-input @error('category') border-danger-500 @enderror" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ old('category') == $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
                @error('category')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tags" class="form-label">Tags (comma separated)</label>
                <input type="text" name="tags" id="tags" value="{{ old('tags') }}" class="form-input" placeholder="e.g. help, assignment, exam">
            </div>

            <div>
                <label for="content" class="form-label">Content</label>
                <textarea name="content" id="content" rows="8" class="form-input @error('content') border-danger-500 @enderror" placeholder="Describe your topic in detail..." required>{{ old('content') }}</textarea>
                @error('content')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-secondary-100">
                <button type="submit" class="btn-primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    Post Discussion
                </button>
                <a href="{{ route('community.index') }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
