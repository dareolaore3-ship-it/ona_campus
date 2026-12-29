@extends('layouts.app')
@section('title', $course->code . ' · coursework')
@section('content')
<x-page-header eyebrow="{{ $course->code }}" title="{{ $course->name }}" subtitle="{{ $course->lecturer?->user?->name ? 'Taught by ' . $course->lecturer->user->name . '. ' : '' }}{{ $course->description }}">
    <a href="{{ route('student.coursework.index') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> All coursework</a>
</x-page-header>
<div class="grid gap-6 xl:grid-cols-[1fr_1.2fr]">
    <section aria-labelledby="m-title" class="space-y-3">
        <h2 id="m-title" class="section-title">Materials</h2>
        @forelse($materials as $m)
            <div class="card p-4"><p class="font-medium text-ink">{{ $m->title }}</p>@if($m->description)<p class="mt-1 text-sm text-ink-muted">{{ $m->description }}</p>@endif
            <p class="mt-2 flex flex-wrap gap-3 text-xs">@if($m->file_path)<a class="link" href="{{ route('coursework.materials.download', $m) }}"><x-icon name="download" class="inline h-3.5 w-3.5" /> {{ $m->original_name }}</a>@endif @if($m->link_url)<a class="link" href="{{ $m->link_url }}" target="_blank" rel="noopener noreferrer">Open link</a>@endif</p></div>
        @empty
            <x-empty title="No materials yet" icon="folder-open" />
        @endforelse
    </section>
    <section aria-labelledby="a-title" class="space-y-3">
        <h2 id="a-title" class="section-title">Assignments</h2>
        @forelse($assignments as $a)
            @php($s = $mine->get($a->id))
            <article id="a-{{ $a->id }}" class="card scroll-mt-24">
                <div class="card-header"><div><h3 class="card-title">{{ $a->title }}</h3><p class="text-xs text-ink-muted">Due {{ $a->due_at->format('D j M Y, H:i') }} · {{ $a->max_score }} marks</p></div>
                    @if($s?->graded_at)<span class="badge-success">{{ rtrim(rtrim(number_format((float) $s->score, 2), '0'), '.') }}/{{ $a->max_score }}</span>@elseif($s)<span class="badge-info">Submitted{{ $s->is_late ? ' late' : '' }}</span>@endif</div>
                <div class="card-body space-y-4">
                    <p class="whitespace-pre-line text-sm text-ink-soft">{{ $a->instructions }}</p>
                    @if($s?->feedback)<div class="notice-card text-sm"><p class="font-semibold text-ink">Feedback</p><p class="mt-1 text-ink-soft">{{ $s->feedback }}</p></div>@endif
                    @unless($s?->graded_at)
                        <form method="POST" action="{{ route('student.coursework.submit', $a) }}" enctype="multipart/form-data" class="space-y-3">@csrf
                            <div><label class="form-label" for="b-{{ $a->id }}">Your answer</label><textarea id="b-{{ $a->id }}" name="body" rows="3" class="form-input">{{ $s?->body }}</textarea></div>
                            <div><label class="form-label" for="f-{{ $a->id }}">Or attach a file</label><input id="f-{{ $a->id }}" type="file" name="file" class="form-input !py-1.5">@if($s?->file_path)<p class="form-help">Current file: {{ $s->original_name }}</p>@endif</div>
                            <button class="btn-primary" type="submit">{{ $s ? 'Update submission' : 'Submit' }}</button>
                            @if($a->due_at->isPast())<p class="form-help text-warning-700">The deadline has passed; a submission now is marked late.</p>@endif
                        </form>
                    @endunless
                </div>
            </article>
        @empty
            <x-empty title="No assignments yet" icon="clipboard-list" />
        @endforelse
    </section>
</div>
@endsection
