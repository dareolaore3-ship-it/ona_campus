@extends('layouts.app')
@section('title', 'Review ' . $course->code)
@php($breadcrumbs = ['Results review' => route('universityadmin.results.review'), $course->code => null])
@section('content')
<x-page-header :eyebrow="$year . ' · Term ' . $semester" :title="trim($course->code . ' ' . $course->name)" subtitle="Check scores before approving. Students see nothing until results are published." />
@php($stages = $results->pluck('approval_stage')->countBy())
<div class="mb-6 flex flex-wrap gap-2">@foreach($stages as $stage => $n)<span class="badge-secondary">{{ \Illuminate\Support\Str::headline($stage) }}: {{ $n }}</span>@endforeach</div>
<div class="table-wrap mb-6"><table class="data-table"><thead><tr><th>Student</th><th class="num">CA</th><th class="num">Exam</th><th class="num">Total</th><th>Grade</th><th class="num">Points</th><th>Stage</th><th></th></tr></thead><tbody>
@foreach($results as $r)
    <tr x-data="{ fix: false }">
        <td><span class="font-medium text-ink">{{ $r->student->user->name }}</span><span class="block text-xs">{{ $r->student->student_id }}</span></td>
        <td class="num">{{ $r->ca_score ?? '—' }}</td><td class="num">{{ $r->exam_score ?? '—' }}</td><td class="num font-semibold text-ink">{{ $r->total_score }}</td><td>{{ $r->grade }}</td><td class="num">{{ $r->grade_points }}</td><td><x-status-badge :status="$r->approval_stage" /></td>
        <td class="text-right">@if($r->status === 'published')<button type="button" class="btn-ghost btn-sm" @click="fix = !fix">Correct</button>
            <form x-cloak x-show="fix" method="POST" action="{{ route('universityadmin.results.correction', $r) }}" class="mt-2 grid gap-2 text-left">@csrf
                <div class="flex gap-2"><input name="ca_score" type="number" step="0.01" class="form-input !min-h-8 w-20" value="{{ $r->ca_score }}" aria-label="New CA"><input name="exam_score" type="number" step="0.01" class="form-input !min-h-8 w-20" value="{{ $r->exam_score }}" aria-label="New exam"></div>
                <input name="reason" required minlength="10" class="form-input !min-h-8" placeholder="Reason (min. 10 characters)" aria-label="Reason"><button class="btn-secondary btn-sm">Request correction</button></form>@endif</td>
    </tr>
@endforeach
</tbody></table></div>
<form method="POST" action="{{ route('universityadmin.results.decide', [$course, 'academic_year' => $year, 'semester' => $semester]) }}" class="card card-body flex flex-col gap-3 lg:flex-row lg:items-end" x-data="{ action: 'approve' }">
    @csrf
    <div><span class="form-label">Action</span>
        <div class="flex flex-wrap gap-3 text-sm">
            <label class="flex items-center gap-2"><input type="radio" name="action" value="approve" x-model="action" class="form-check"> Approve submitted</label>
            <label class="flex items-center gap-2"><input type="radio" name="action" value="publish" x-model="action" class="form-check"> Publish approved</label>
            <label class="flex items-center gap-2"><input type="radio" name="action" value="reject" x-model="action" class="form-check"> Return to lecturer</label>
        </div></div>
    <div class="flex-1" x-show="action === 'reject'" x-cloak><label class="form-label" for="note">What needs fixing</label><input id="note" name="note" class="form-input" :required="action === 'reject'"></div>
    <button class="btn-primary">Confirm</button>
</form>
@endsection
