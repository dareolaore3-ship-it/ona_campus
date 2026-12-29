@extends('layouts.app')
@section('title', 'Registration approvals')
@php($breadcrumbs = ['Registry' => route('registry.dashboard'), 'Registration approvals' => null])
@section('content')
<x-page-header eyebrow="Registry" title="Course registration approvals" subtitle="Registrations waiting for a decision. Approved courses count toward the student's units immediately." />
@if($pending->isEmpty())
    <x-empty title="Nothing waiting" icon="list-checks">When registration approval is switched on, new registrations appear here.</x-empty>
@else
<div class="table-wrap"><table class="data-table"><thead><tr><th>Student</th><th>Course</th><th>Units</th><th>Session · term</th><th>Requested</th><th class="text-right">Decision</th></tr></thead><tbody>
@foreach($pending as $e)
    <tr>
        <td><span class="font-medium text-ink">{{ $e->student->user->name }}</span><span class="block text-xs">{{ $e->student->student_id }} · Level {{ $e->student->year }}</span></td>
        <td>{{ $e->course->code }} {{ $e->course->name }}</td><td class="num">{{ $e->course->credits }}</td><td>{{ $e->academic_year }} · {{ $e->semester }}</td><td class="text-xs">{{ $e->created_at->diffForHumans() }}@if(current_institution()?->setting('registration_requires_hod_approval'))<span class="mt-1 block">@if($e->hod_approved_at)<span class="badge-success">HOD approved</span>@else<span class="badge-warning">Awaiting HOD</span>@endif</span>@endif</td>
        <td class="text-right" x-data="{ reject: false }">
            <div class="flex justify-end gap-2">
                <form method="POST" action="{{ route('registry.registrations.approve', $e) }}">@csrf<button class="btn-primary btn-sm">Approve</button></form>
                <button type="button" class="btn-ghost btn-sm" @click="reject = !reject">Decline</button>
            </div>
            <form x-cloak x-show="reject" method="POST" action="{{ route('registry.registrations.reject', $e) }}" class="mt-2 flex gap-2">@csrf<label class="sr-only" for="note-{{ $e->id }}">Reason</label><input id="note-{{ $e->id }}" name="note" required class="form-input !min-h-8" placeholder="Reason the student will see"><button class="btn-danger btn-sm">Send</button></form>
        </td>
    </tr>
@endforeach
</tbody></table></div>
<div class="mt-4">{{ $pending->links() }}</div>
@endif
@endsection
