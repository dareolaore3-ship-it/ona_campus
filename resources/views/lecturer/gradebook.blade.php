@extends('layouts.app')
@section('title', 'Gradebook · ' . $course->code)
@php($breadcrumbs = ['Courses' => route('lecturer.courses'), $course->code . ' gradebook' => null])
@section('content')
<x-page-header :eyebrow="$year . ' · Term ' . $semester" :title="trim($course->code . ' ' . $course->name)" :subtitle="$scale ? 'Continuous assessment out of ' . $scale->ca_max . ', examination out of ' . $scale->exam_max . '. Grades follow your institution\'s ' . $scale->name . '.' : null">
    <a href="{{ route('lecturer.courses.students', $course) }}" class="btn-ghost"><x-icon name="users" class="h-4 w-4" /> Class list</a>
</x-page-header>

@if(! $scale)
    <x-empty title="No grading scale yet" icon="sliders-horizontal">Your institution administrator needs to set up a grading scale before scores can be entered here.</x-empty>
@elseif($enrolments->isEmpty())
    <x-empty title="No registered students" icon="users">Students appear here once their registration for this course and term is confirmed.</x-empty>
@else
    @php($locked = $results->filter(fn ($r) => ! in_array($r->approval_stage, ['draft', 'rejected'], true))->count())
    @php($returned = $results->firstWhere('approval_stage', 'rejected'))
    @if($returned)<div class="alert-warning mb-4"><x-icon name="triangle-alert" class="h-5 w-5 shrink-0" /><span>Returned for review: “{{ $returned->review_note }}”. Update the scores and submit again.</span></div>@endif
    <form method="POST" action="{{ route('lecturer.gradebook.save', [$course, 'academic_year' => $year, 'semester' => $semester]) }}" x-data="gradebook(@js(['ca' => $scale->ca_max, 'exam' => $scale->exam_max, 'bands' => $scale->bands->map(fn ($b) => [$b->min_score, $b->grade])->values()]))">
        @csrf
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Scores for {{ $course->code }}</caption>
                <thead><tr><th>Student</th><th class="num">CA /{{ $scale->ca_max }}</th><th class="num">Exam /{{ $scale->exam_max }}</th><th class="num">Total</th><th>Grade</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($enrolments as $e)
                    @php($r = $results[$e->student_id] ?? null)
                    @php($editable = ! $r || in_array($r->approval_stage, ['draft', 'rejected'], true))
                    <tr x-data="{ ca: @js($r?->ca_score), exam: @js($r?->exam_score) }">
                        <td><span class="font-medium text-ink">{{ $e->student->user->name }}</span><span class="block text-xs">{{ $e->student->student_id }}</span></td>
                        <td class="num"><input type="number" step="0.01" min="0" max="{{ $scale->ca_max }}" name="scores[{{ $e->student_id }}][ca]" x-model="ca" class="form-input !min-h-8 w-24 text-right" aria-label="CA for {{ $e->student->user->name }}" @disabled(! $editable)></td>
                        <td class="num"><input type="number" step="0.01" min="0" max="{{ $scale->exam_max }}" name="scores[{{ $e->student_id }}][exam]" x-model="exam" class="form-input !min-h-8 w-24 text-right" aria-label="Exam for {{ $e->student->user->name }}" @disabled(! $editable)></td>
                        <td class="num font-semibold text-ink" x-text="total(ca, exam) ?? '{{ $r?->total_score ?? '—' }}'">{{ $r?->total_score ?? '—' }}</td>
                        <td class="font-semibold" x-text="grade(ca, exam) ?? '{{ $r?->grade ?? '—' }}'">{{ $r?->grade ?? '—' }}</td>
                        <td>@if($r)<x-status-badge :status="$r->approval_stage" />@else<span class="text-xs text-ink-muted">Not entered</span>@endif
                            @if($r && $r->status === 'published')
                                <details class="mt-1 text-xs"><summary class="cursor-pointer text-primary-700">Request correction</summary>
                                    <div class="mt-2 grid gap-2" x-data>
                                        <input form="corr-{{ $r->id }}" name="ca_score" type="number" step="0.01" class="form-input !min-h-8" placeholder="New CA" value="{{ $r->ca_score }}" aria-label="New CA">
                                        <input form="corr-{{ $r->id }}" name="exam_score" type="number" step="0.01" class="form-input !min-h-8" placeholder="New exam" value="{{ $r->exam_score }}" aria-label="New exam">
                                        <input form="corr-{{ $r->id }}" name="reason" required minlength="10" class="form-input !min-h-8" placeholder="Reason" aria-label="Reason">
                                        <button form="corr-{{ $r->id }}" class="btn-secondary btn-sm">Send for approval</button>
                                    </div></details>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Save draft</button>
            <span class="text-xs text-ink-muted">Totals and grades preview as you type; the server re-checks every score.</span>
        </div>
    </form>
    @foreach($results->where('status', 'published') as $r)
        <form id="corr-{{ $r->id }}" method="POST" action="{{ route('lecturer.results.correction', $r) }}" class="hidden">@csrf</form>
    @endforeach
    <form method="POST" action="{{ route('lecturer.gradebook.submit', [$course, 'academic_year' => $year, 'semester' => $semester]) }}" class="card mt-6 flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
        @csrf
        <div><p class="font-semibold">Submit for {{ $requiresApproval ? 'approval' : 'review' }}</p><p class="text-sm text-ink-muted">Submitted results are locked. Your institution approves and publishes them; after that, changes need an approved correction.</p></div>
        <button class="btn-accent" onclick="return confirm('Submit all draft results for this course? You will not be able to edit them afterwards.')"><x-icon name="send" class="h-4 w-4" /> Submit results</button>
    </form>
    @if($locked)<p class="mt-3 text-xs text-ink-muted">{{ $locked }} result(s) already submitted, approved or published.</p>@endif
@endif
@endsection
@push('scripts')
@endpush
