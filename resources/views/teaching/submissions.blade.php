@extends('layouts.app')
@section('title', $assignment->title . ' · submissions')
@section('content')
<x-page-header eyebrow="{{ $assignment->course->code }} assignment" title="{{ $assignment->title }}" subtitle="Due {{ $assignment->due_at->format('D j M Y, H:i') }} · {{ $assignment->max_score }} marks">
    <a href="{{ route('lecturer.coursework', $assignment->course) }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> Back</a>
</x-page-header>
<div class="table-wrap"><table class="data-table">
    <thead><tr><th>Student</th><th>Submission</th><th>Status</th><th>Score &amp; feedback</th></tr></thead>
    <tbody>@forelse($roster as $student)
        @php($s = $subs->get($student->id))
        <tr>
            <td class="font-medium text-ink">{{ $student->user?->name }}<span class="block text-xs font-normal text-ink-muted">{{ $student->student_id }}</span></td>
            <td class="max-w-sm">@if($s)@if($s->body)<p class="line-clamp-3 text-sm">{{ $s->body }}</p>@endif @if($s->file_path)<a class="link text-xs" href="{{ route('coursework.submissions.download', $s) }}">{{ $s->original_name }}</a>@endif<p class="text-xs text-ink-muted">{{ $s->submitted_at->format('j M, H:i') }}</p>@else<span class="text-ink-muted">—</span>@endif</td>
            <td>@if(! $s)<span class="badge-secondary">Not submitted</span>@elseif($s->graded_at)<span class="badge-success">Marked</span>@elseif($s->is_late)<span class="badge-warning">Late</span>@else<span class="badge-info">Submitted</span>@endif</td>
            <td>@if($s)<form method="POST" action="{{ route('lecturer.coursework.grade', $s) }}" class="flex flex-wrap items-center gap-2">@csrf
                <label class="sr-only" for="score-{{ $s->id }}">Score</label><input id="score-{{ $s->id }}" type="number" step="0.5" min="0" max="{{ $assignment->max_score }}" name="score" value="{{ $s->score }}" class="form-input w-20" required>
                <label class="sr-only" for="fb-{{ $s->id }}">Feedback</label><input id="fb-{{ $s->id }}" name="feedback" value="{{ $s->feedback }}" class="form-input w-48" placeholder="Feedback">
                <button class="btn-secondary btn-sm" type="submit">Save</button></form>@endif</td>
        </tr>
    @empty
        <tr><td colspan="4" class="py-8 text-center text-ink-muted">No registered students yet.</td></tr>
    @endforelse</tbody>
</table></div>
@endsection
