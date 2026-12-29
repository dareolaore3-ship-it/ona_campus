@extends('layouts.app')
@section('title', 'Registration approvals · ' . institution_name())
@section('content')
<div class="space-y-6">
<x-page-header eyebrow="Head of department" title="Course registration approvals" :subtitle="$scopeLabel . ' · registrations for your department\'s courses. ' . ($hodStep ? 'You approve first; the registry gives the final approval.' : 'Your institution has not switched on the HOD step, so the registry approves these directly. You can still decline.')" />
@if($pending->isEmpty())
    <x-empty title="Nothing waiting" icon="list-checks">Registrations for your department's courses appear here while they wait for a decision.</x-empty>
@else
<div class="table-wrap"><table class="data-table"><caption class="sr-only">Pending registrations</caption><thead><tr><th scope="col">Student</th><th scope="col">Course</th><th scope="col" class="num">Units</th><th scope="col">Session · term</th><th scope="col">Stage</th><th scope="col" class="text-right">Decision</th></tr></thead><tbody>
@foreach($pending as $e)
    <tr>
        <td><span class="font-medium text-ink">{{ $e->student->user->name }}</span><span class="block text-xs">{{ $e->student->student_id }} · Level {{ $e->student->year }}</span></td>
        <td>{{ $e->course->code }} {{ $e->course->name }}</td><td class="num">{{ $e->course->credits }}</td><td>{{ $e->academic_year }} · {{ $e->semester }}</td>
        <td>@if($e->hod_approved_at)<span class="badge-success">Approved by HOD</span>@else<span class="badge-warning">Awaiting HOD</span>@endif</td>
        <td class="text-right" x-data="{ reject: false }">
            <div class="flex justify-end gap-2">
                @if($hodStep && ! $e->hod_approved_at)<form method="POST" action="{{ route('hod.registrations.approve', $e) }}">@csrf<button class="btn-primary btn-sm">Approve</button></form>@endif
                <button type="button" class="btn-ghost btn-sm" @click="reject = !reject" :aria-expanded="reject">Decline</button>
            </div>
            <form x-cloak x-show="reject" method="POST" action="{{ route('hod.registrations.reject', $e) }}" class="mt-2 flex gap-2">@csrf<label class="sr-only" for="note-{{ $e->id }}">Reason</label><input id="note-{{ $e->id }}" name="note" required class="form-input !min-h-8" placeholder="Reason the student will see"><button class="btn-danger btn-sm">Send</button></form>
        </td>
    </tr>
@endforeach
</tbody></table></div>
{{ $pending->links() }}
@endif
</div>
@endsection
