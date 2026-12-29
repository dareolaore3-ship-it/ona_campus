@extends('layouts.app')
@section('title', 'Timetable · ' . institution_name())
@section('content')
<div class="space-y-6">
<x-page-header :eyebrow="$canManage ? 'Department officer' : 'Faculty officer'" title="Timetable" :subtitle="$scopeLabel . ' · session ' . $year . ($canManage ? '. Entries are checked for clashes across the whole institution.' : '. Read-only oversight of every class and exam in your faculty.')" />
@if($canManage)
<form method="POST" action="{{ route('department.officer.timetable.store') }}" class="card">@csrf
    <div class="card-header"><h2 class="card-title">Add a class or exam</h2></div>
    <div class="card-body field-grid lg:grid-cols-4">
        <input type="hidden" name="academic_year" value="{{ $year }}">
        <div><label class="form-label" for="tt-course">Course</label><select id="tt-course" name="course_id" class="form-input" required>@foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->code }} · {{ $c->name }}</option>@endforeach</select></div>
        <div><label class="form-label" for="tt-type">Type</label><select id="tt-type" name="entry_type" class="form-input"><option value="class">Weekly class</option><option value="exam">Exam</option></select></div>
        <div><label class="form-label" for="tt-day">Day (classes)</label><select id="tt-day" name="day" class="form-input"><option value="">—</option>@foreach($days as $d)<option>{{ $d }}</option>@endforeach</select></div>
        <div><label class="form-label" for="tt-date">Date (exams)</label><input id="tt-date" type="date" name="exam_date" class="form-input"></div>
        <div><label class="form-label" for="tt-start">Starts</label><input id="tt-start" type="time" name="start_time" class="form-input" required></div>
        <div><label class="form-label" for="tt-end">Ends</label><input id="tt-end" type="time" name="end_time" class="form-input" required></div>
        <div><label class="form-label" for="tt-venue">Venue</label>@if($venues->isNotEmpty())<select id="tt-venue" name="venue_id" class="form-input">@foreach($venues as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select>@else<input id="tt-venue" name="venue" class="form-input" required>@endif</div>
        <div><label class="form-label" for="tt-lect">Lecturer</label><select id="tt-lect" name="lecturer_id" class="form-input"><option value="">Course lecturer</option>@foreach($lecturers as $l)<option value="{{ $l->id }}">{{ $l->user?->name }}</option>@endforeach</select></div>
    </div>
    <div class="card-body pt-0"><button class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add entry</button></div>
</form>
@endif
@if($entries->isEmpty())
    <x-empty title="No timetable entries yet" icon="calendar-range">Classes and exams for courses in your {{ $canManage ? 'department' : 'faculty' }} appear here.</x-empty>
@else
<div class="table-wrap"><table class="data-table"><caption class="sr-only">Timetable entries</caption><thead><tr><th scope="col">Course</th><th scope="col">Type</th><th scope="col">When</th><th scope="col">Venue</th><th scope="col">Lecturer</th><th scope="col">Department</th>@if($canManage)<th scope="col" class="text-right"><span class="sr-only">Actions</span></th>@endif</tr></thead><tbody>
@foreach($entries as $e)
    <tr><td><span class="font-mono text-xs text-ink-muted">{{ $e->course?->code }}</span><span class="block text-ink">{{ $e->course?->name }}</span></td><td>{{ ucfirst($e->entry_type) }}</td><td class="whitespace-nowrap">{{ $e->entry_type === 'exam' ? optional($e->exam_date)->format('D j M Y') : $e->day }} · {{ substr((string) $e->start_time, 0, 5) }}–{{ substr((string) $e->end_time, 0, 5) }}</td><td>{{ $e->venue }}</td><td>{{ $e->lecturer?->user?->name ?? '—' }}</td><td>{{ $e->department?->name }}</td>
    @if($canManage)<td class="text-right"><form method="POST" action="{{ route('department.officer.timetable.destroy', $e) }}">@csrf @method('DELETE')<button class="btn-ghost btn-sm" aria-label="Remove {{ $e->course?->code }} entry"><x-icon name="trash-2" class="h-4 w-4" /> Remove</button></form></td>@endif</tr>
@endforeach
</tbody></table></div>
@endif
</div>
@endsection
