@extends('layouts.app')
@section('title', 'Results review')
@php($breadcrumbs = ['Results review' => null])
@section('content')
<x-page-header eyebrow="Academics" title="Results review & publication" subtitle="Approve what lecturers submit, publish when ready, and decide corrections to published results. Every decision is written to the audit log." />
@unless(current_institution()?->setting('results_require_approval'))
    <div class="alert-info mb-6"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>Approval is currently optional: lecturers using the quick results form can publish directly. Turn on “Results need approval” in <a class="link" href="{{ route('universityadmin.academics.settings') }}">settings</a> to require review.</span></div>
@endunless
<section class="card mb-8" aria-labelledby="b-h">
    <div class="card-header"><h2 id="b-h" class="card-title">Batches awaiting action</h2></div>
    @if($batches->isEmpty())
        <div class="card-body"><x-empty title="No submitted results" icon="badge-check" class="border-0" /></div>
    @else
    <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Course</th><th>Session · term</th><th>Stage</th><th class="num">Results</th><th></th></tr></thead><tbody>
        @foreach($batches as $b)
            @php($c = $courses[$b->course_id] ?? null)
            <tr><td class="font-medium text-ink">{{ $c?->code }} {{ $c?->name }}</td><td>{{ $b->academic_year }} · {{ $b->semester }}</td><td><x-status-badge :status="$b->approval_stage" /></td><td class="num">{{ $b->total }}</td>
                <td class="text-right"><a class="btn-secondary btn-sm" href="{{ route('universityadmin.results.batch', [$b->course_id, 'academic_year' => $b->academic_year, 'semester' => $b->semester]) }}">Review</a></td></tr>
        @endforeach
    </tbody></table></div>
    @endif
</section>

<section class="card" aria-labelledby="c-h">
    <div class="card-header"><h2 id="c-h" class="card-title">Correction requests</h2></div>
    @forelse($corrections as $c)
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 last:border-0 lg:flex-row lg:items-center lg:justify-between">
            <div class="text-sm">
                <p class="font-medium text-ink">{{ $c->result->course->code }} · {{ $c->result->student->user->name }} ({{ $c->result->student->student_id }})</p>
                <p class="text-ink-muted">CA {{ $c->old_values['ca_score'] ?? '—' }} → {{ $c->new_values['ca_score'] ?? '—' }}, Exam {{ $c->old_values['exam_score'] ?? '—' }} → {{ $c->new_values['exam_score'] ?? '—' }} · current grade {{ $c->old_values['grade'] ?? '—' }}</p>
                <p class="mt-1 text-ink-soft">“{{ $c->reason }}” — {{ $c->requester->name }}, {{ $c->created_at->diffForHumans() }}</p>
            </div>
            @if($c->requested_by === auth()->id())
                <span class="badge-secondary">Requested by you — another officer must decide</span>
            @else
            <form method="POST" action="{{ route('universityadmin.results.corrections.decide', $c) }}" class="flex flex-wrap items-center gap-2">@csrf
                <label class="sr-only" for="cn-{{ $c->id }}">Note</label><input id="cn-{{ $c->id }}" name="note" class="form-input !min-h-8 w-48" placeholder="Note (optional)">
                <button name="decision" value="approve" class="btn-primary btn-sm">Approve</button>
                <button name="decision" value="reject" class="btn-ghost btn-sm">Decline</button>
            </form>
            @endif
        </div>
    @empty
        <div class="card-body"><p class="text-sm text-ink-muted">No pending corrections.</p></div>
    @endforelse
</section>
@endsection
