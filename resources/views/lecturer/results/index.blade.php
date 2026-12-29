@extends('layouts.app')
@section('title', 'Results · ' . institution_name())
@php
    $requiresApproval = (bool) auth()->user()->university?->setting('results_require_approval');
    $drafts = $results->getCollection()->where('status', 'draft')->filter(fn ($r) => in_array($r->approval_stage, [null, 'draft', 'rejected'], true));
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Teaching" title="Results" :subtitle="'Enter scores per student, then ' . ($requiresApproval ? 'submit them for approval. Students see them once your institution publishes.' : 'publish them. Students are notified when results are published.')">
        @if($selectedCourse)<a href="{{ route('lecturer.gradebook', $selectedCourse) }}" class="btn-secondary"><x-icon name="notebook-pen" class="h-4 w-4" /> Open gradebook</a>@endif
    </x-page-header>

    <form method="GET" class="flex flex-wrap items-end gap-3" aria-label="Choose course">
        <div class="min-w-[16rem] flex-1 sm:flex-none"><label for="course" class="form-label">Course</label><select id="course" name="course" class="form-input"><option value="">Choose a course…</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected($selectedCourse?->id === $course->id)>{{ $course->code }} · {{ $course->name }}</option>@endforeach</select></div>
        <button type="submit" class="btn-primary">Load class</button>
    </form>

    @if($selectedCourse)
        <section class="card" aria-labelledby="enter-h">
            <div class="card-header"><h2 id="enter-h" class="card-title">Enter results · {{ $selectedCourse->code }}</h2><span class="text-xs text-ink-muted">Each row saves on its own · scores out of 100</span></div>
            @if($enrolledStudents->isEmpty())
                <div class="card-body"><x-empty title="No enrolled students" icon="users" /></div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead><tr><th scope="col">Student</th>@foreach(['CA', 'Mid-term', 'Exam', 'Practical'] as $h)<th scope="col" class="num">{{ $h }}</th>@endforeach<th scope="col">Saved</th><th scope="col"><span class="sr-only">Save</span></th></tr></thead>
                        <tbody>
                            @foreach($enrolledStudents as $student)
                                @php($result = $existingResults->get($student->id))
                                @php($fid = 'r-' . $student->id)
                                <tr>
                                    <td><span class="font-medium text-ink">{{ $student->user?->name }}</span><span class="block font-mono text-xs text-ink-muted">{{ $student->student_id }}</span>
                                        <form id="{{ $fid }}" method="POST" action="{{ route('lecturer.results.store') }}">@csrf<input type="hidden" name="student_id" value="{{ $student->id }}"><input type="hidden" name="course_id" value="{{ $selectedCourse->id }}"><input type="hidden" name="semester" value="{{ $selectedCourse->semester }}"><input type="hidden" name="academic_year" value="{{ $selectedCourse->academic_year ?? now()->year . '-' . (now()->year + 1) }}"></form></td>
                                    @foreach(['assignment_score' => 'CA', 'midterm_score' => 'Mid-term', 'final_score' => 'Exam', 'practical_score' => 'Practical'] as $field => $label)
                                        <td class="num"><label class="sr-only" for="{{ $field }}_{{ $student->id }}">{{ $label }} for {{ $student->user?->name }}</label><input form="{{ $fid }}" id="{{ $field }}_{{ $student->id }}" type="number" name="{{ $field }}" min="0" max="100" step="0.01" inputmode="decimal" value="{{ $result?->$field }}" class="form-input w-20 text-right"></td>
                                    @endforeach
                                    <td class="whitespace-nowrap">@if($result)<span class="font-medium text-ink">{{ $result->total_score ?? '—' }}</span> <span class="badge-{{ $result->getGradeColor() }}">{{ $result->grade ?? '—' }}</span>@else<span class="text-ink-muted">—</span>@endif</td>
                                    <td><button form="{{ $fid }}" type="submit" class="btn-secondary btn-sm">Save</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <section aria-labelledby="saved-h" class="space-y-3">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 id="saved-h" class="section-title">Saved results</h2>
            <form method="GET" class="flex items-end gap-2" aria-label="Filter saved results">
                @if($selectedCourse)<input type="hidden" name="course" value="{{ $selectedCourse->id }}">@endif
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="form-input !min-h-9 !py-1.5 text-sm" onchange="this.form.submit()"><option value="">All statuses</option>@foreach(['draft', 'published'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
            </form>
        </div>
        @if($results->isEmpty())
            <x-empty title="No results saved yet" icon="notebook-pen">Choose a course above and enter scores.</x-empty>
        @else
            <form method="POST" action="{{ route('lecturer.results.publish') }}">
                @csrf
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col" class="w-10"><span class="sr-only">Select</span></th><th scope="col">Student</th><th scope="col">Course</th><th scope="col" class="num">Total</th><th scope="col">Grade</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                            @foreach($results as $result)
                                @php($selectable = $drafts->contains('id', $result->id))
                                <tr>
                                    <td>@if($selectable)<input type="checkbox" name="result_ids[]" value="{{ $result->id }}" class="form-check" aria-label="Select result for {{ $result->student?->user?->name }}">@endif</td>
                                    <td class="text-ink">{{ $result->student?->user?->name }}</td>
                                    <td class="font-mono text-xs">{{ $result->course?->code }}</td>
                                    <td class="num">{{ $result->total_score ?? '—' }}</td>
                                    <td><span class="badge-{{ $result->getGradeColor() }}">{{ $result->grade ?? '—' }}</span></td>
                                    <td>@if($result->status === 'draft' && $result->approval_stage === 'submitted')<span class="badge-info">Submitted</span>@else<x-status-badge :status="$result->status" />@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($drafts->isNotEmpty())
                    <div class="mt-3 flex flex-wrap items-center gap-3"><button type="submit" class="btn-primary">{{ $requiresApproval ? 'Submit selected for approval' : 'Publish selected' }}</button><span class="text-xs text-ink-muted">Only draft results can be selected.</span></div>
                @endif
            </form>
            {{ $results->links() }}
        @endif
    </section>
</div>
@endsection
