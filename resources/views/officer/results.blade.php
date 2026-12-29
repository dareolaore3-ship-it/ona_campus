@extends('layouts.app')
@section('title', 'Results review · ' . institution_name())
@section('content')
<div class="space-y-6">
<x-page-header :eyebrow="$step === 'faculty' ? 'Faculty officer' : 'Head of department'" title="Results review" :subtitle="$scopeLabel . ' · ' . ($step === 'faculty' ? 'Faculty-level review comes after any department review and before institution approval.' : 'Department review comes after the lecturer submits and before faculty or institution approval.')" />
@unless($enabled)
    <div class="alert alert-info" role="status"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>Your institution has not switched on the {{ $step === 'faculty' ? 'faculty' : 'head-of-department' }} review step, so results go straight to institution approval. You can see what is in progress below.</span></div>
@endunless
@if($batches->isEmpty())
    <x-empty title="No results in review" icon="notebook-pen">Result batches for courses in your {{ $step === 'faculty' ? 'faculty' : 'department' }} appear here once lecturers submit them.</x-empty>
@else
<div class="table-wrap"><table class="data-table"><caption class="sr-only">Result batches in review</caption><thead><tr><th scope="col">Course</th><th scope="col">Session · term</th><th scope="col">Stage</th><th scope="col" class="num">Results</th><th scope="col" class="text-right">Action</th></tr></thead><tbody>
@foreach($batches as $b)
    @php($c = $courses[$b->course_id] ?? null)
    <tr>
        <td class="font-medium text-ink">{{ $c?->code }} {{ $c?->name }}</td><td>{{ $b->academic_year }} · {{ $b->semester }}</td><td><x-status-badge :status="$b->approval_stage" /></td><td class="num">{{ $b->total }}</td>
        <td class="text-right">
            @if($enabled && $b->actionable && $c)
            <div x-data="{ ret: false }">
                <div class="flex justify-end gap-2">
                    <form method="POST" action="{{ route($prefix . '.results.decide', [$c, 'academic_year' => $b->academic_year, 'semester' => $b->semester]) }}">@csrf<input type="hidden" name="action" value="approve"><button class="btn-primary btn-sm">Approve</button></form>
                    <button type="button" class="btn-ghost btn-sm" @click="ret = !ret" :aria-expanded="ret">Return</button>
                </div>
                <form x-cloak x-show="ret" method="POST" action="{{ route($prefix . '.results.decide', [$c, 'academic_year' => $b->academic_year, 'semester' => $b->semester]) }}" class="mt-2 flex gap-2">@csrf<input type="hidden" name="action" value="return"><label class="sr-only" for="n-{{ $loop->index }}">Reason</label><input id="n-{{ $loop->index }}" name="note" required class="form-input !min-h-8" placeholder="What the lecturer should check"><button class="btn-danger btn-sm">Send back</button></form>
            </div>
            @else<span class="text-xs text-ink-muted">Not at your stage</span>@endif
        </td>
    </tr>
@endforeach
</tbody></table></div>
@endif
</div>
@endsection
