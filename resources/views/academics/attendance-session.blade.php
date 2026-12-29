@extends('layouts.app')
@section('title', 'Register · ' . $session->course->code)
@php($breadcrumbs = ['Attendance' => route('universityadmin.attendance.report', ['course' => $session->course_id]), $session->date->format('j M Y') => null])
@section('content')
<x-page-header :eyebrow="$session->course->code . ' · ' . $session->academic_year . ' · Term ' . $session->semester" :title="'Register for ' . $session->date->format('l j F Y')" :subtitle="$session->topic" />
<div class="table-wrap"><table class="data-table"><thead><tr><th>Student</th><th>Status</th><th>History</th><th>Correct</th></tr></thead><tbody>
@foreach($session->records->sortBy('student.student_id') as $record)
    <tr>
        <td><span class="font-medium text-ink">{{ $record->student->user->name }}</span><span class="block text-xs">{{ $record->student->student_id }}</span></td>
        <td><x-status-badge :status="$record->status" /></td>
        <td class="text-xs">@forelse($record->corrections as $c)<p>{{ $c->old_status }} → {{ $c->new_status }} by {{ $c->changer->name }}, {{ $c->created_at->format('j M H:i') }}: “{{ $c->reason }}”</p>@empty<span class="text-ink-muted">Original</span>@endforelse</td>
        <td><form method="POST" action="{{ route($correctRoute, $record) }}" class="flex flex-wrap gap-2">@csrf
            <label class="sr-only" for="st-{{ $record->id }}">New status</label><select id="st-{{ $record->id }}" name="status" class="form-input !min-h-8 !py-1 w-28">@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected($record->status === $k)>{{ $v }}</option>@endforeach</select>
            <label class="sr-only" for="rs-{{ $record->id }}">Reason</label><input id="rs-{{ $record->id }}" name="reason" required minlength="5" class="form-input !min-h-8 w-44" placeholder="Reason">
            <button class="btn-secondary btn-sm">Save</button></form></td>
    </tr>
@endforeach
</tbody></table></div>
@endsection
