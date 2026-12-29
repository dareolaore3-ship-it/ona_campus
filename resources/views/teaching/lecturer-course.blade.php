@extends('layouts.app')
@section('title', $course->code . ' coursework · ' . institution_name())
@section('content')
<x-page-header eyebrow="{{ $course->code }} · {{ $enrolled }} registered" title="{{ $course->name }}" subtitle="Share materials and set assignments. Registered students are notified of anything new.">
    <a href="{{ route('lecturer.gradebook', $course) }}" class="btn-secondary"><x-icon name="notebook-pen" class="h-4 w-4" /> Gradebook</a>
    <a href="{{ route('lecturer.courses') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> My courses</a>
</x-page-header>
<div class="grid gap-6 xl:grid-cols-2">
    <section class="space-y-4" aria-labelledby="mat-title">
        <h2 id="mat-title" class="section-title">Materials</h2>
        <form method="POST" action="{{ route('lecturer.coursework.materials.store', $course) }}" enctype="multipart/form-data" class="card card-body space-y-3">@csrf
            <div><label class="form-label" for="m-title">Title</label><input id="m-title" name="title" class="form-input" required value="{{ old('title') }}"></div>
            <div><label class="form-label" for="m-desc">Description <span class="font-normal text-ink-muted">(optional)</span></label><textarea id="m-desc" name="description" rows="2" class="form-input">{{ old('description') }}</textarea></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="form-label" for="m-file">File</label><input id="m-file" type="file" name="file" class="form-input !py-1.5">@error('file')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="m-link">Or a link</label><input id="m-link" type="url" name="link_url" class="form-input" placeholder="https://" value="{{ old('link_url') }}"></div>
            </div>
            <div class="flex justify-end"><button class="btn-primary" type="submit"><x-icon name="upload" class="h-4 w-4" /> Share</button></div>
        </form>
        @forelse($materials as $m)
            <div class="card flex items-start justify-between gap-4 p-4">
                <div class="min-w-0"><p class="font-medium text-ink">{{ $m->title }}</p>@if($m->description)<p class="mt-1 text-sm text-ink-muted">{{ $m->description }}</p>@endif
                    <p class="mt-2 flex flex-wrap gap-3 text-xs">@if($m->file_path)<a class="link" href="{{ route('coursework.materials.download', $m) }}">{{ $m->original_name }}</a>@endif @if($m->link_url)<a class="link" href="{{ $m->link_url }}" rel="noopener noreferrer" target="_blank">Open link</a>@endif <span class="text-ink-muted">{{ $m->created_at->format('j M Y') }}</span></p></div>
                <form method="POST" action="{{ route('lecturer.coursework.materials.destroy', $m) }}" onsubmit="return confirm('Remove this material?')">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-danger-700" type="submit"><x-icon name="trash-2" class="h-4 w-4" /><span class="sr-only">Remove {{ $m->title }}</span></button></form>
            </div>
        @empty
            <x-empty title="No materials shared yet" icon="folder-open" />
        @endforelse
    </section>
    <section class="space-y-4" aria-labelledby="asg-title">
        <h2 id="asg-title" class="section-title">Assignments</h2>
        <form method="POST" action="{{ route('lecturer.coursework.assignments.store', $course) }}" class="card card-body space-y-3">@csrf
            <div><label class="form-label" for="a-title">Title</label><input id="a-title" name="title" class="form-input" required value="{{ old('title') }}"></div>
            <div><label class="form-label" for="a-ins">Instructions</label><textarea id="a-ins" name="instructions" rows="3" class="form-input" required>{{ old('instructions') }}</textarea></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="form-label" for="a-due">Due</label><input id="a-due" type="datetime-local" name="due_at" class="form-input" required value="{{ old('due_at') }}">@error('due_at')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="a-max">Marks</label><input id="a-max" type="number" min="1" max="1000" name="max_score" class="form-input" value="{{ old('max_score', 20) }}" required></div>
            </div>
            <div class="flex justify-end"><button class="btn-primary" type="submit"><x-icon name="plus" class="h-4 w-4" /> Set assignment</button></div>
        </form>
        @forelse($assignments as $a)
            <a href="{{ route('lecturer.coursework.submissions', $a) }}" class="card card-hover flex items-center justify-between gap-4 p-4">
                <div><p class="font-medium text-ink">{{ $a->title }}</p><p class="text-xs text-ink-muted">Due {{ $a->due_at->format('D j M, H:i') }} · {{ $a->max_score }} marks</p></div>
                <span class="chip">{{ $a->submissions_count }} / {{ $enrolled }} submitted</span>
            </a>
        @empty
            <x-empty title="No assignments yet" icon="clipboard-list" />
        @endforelse
    </section>
</div>
@endsection
