@extends('layouts.app')
@section('title', $title . ' · ' . institution_name())
@php
    $role = auth()->user()->role->slug;
    $prefix = str_replace('-', '.', $role);
    $isHod = $role === \App\Models\Role::HOD;
    $isDeptOfficer = $role === \App\Models\Role::DEPARTMENT_OFFICER;
    $lecturers = $lecturers ?? collect();
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Records" :title="$title" :subtitle="($department?->name ?? 'Institution-wide') . ' · ' . number_format($records->total()) . ' on record'" />
    @if($type === 'courses' && $isDeptOfficer && $department)
        <form method="POST" action="{{ route('department.officer.courses.store') }}" class="card">@csrf
            <div class="card-header"><h2 class="card-title">Add a course to {{ $department->name }}</h2></div>
            <div class="card-body field-grid lg:grid-cols-6">
                <div><label class="form-label" for="c-code">Code</label><input id="c-code" name="code" value="{{ old('code') }}" class="form-input font-mono" required maxlength="20"></div>
                <div class="lg:col-span-2"><label class="form-label" for="c-name">Title</label><input id="c-name" name="name" value="{{ old('name') }}" class="form-input" required maxlength="150"></div>
                <div><label class="form-label" for="c-units">Units</label><input id="c-units" type="number" name="credits" min="0" max="12" value="{{ old('credits', 3) }}" class="form-input" required></div>
                <div><label class="form-label" for="c-level">Level</label><select id="c-level" name="year" class="form-input">@foreach(range(1, 7) as $y)<option value="{{ $y }}">{{ $y }}00</option>@endforeach</select></div>
                <div><label class="form-label" for="c-sem">Semester</label><select id="c-sem" name="semester" class="form-input"><option value="1">First</option><option value="2">Second</option><option value="3">Third</option></select></div>
                <input type="hidden" name="type" value="core">
            </div>
            <div class="card-body pt-0"><button class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add course</button></div>
        </form>
    @endif
    @if($records->isEmpty())
        <x-empty :title="'No ' . strtolower($type) . ' in this scope yet'" icon="folder-open" />
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">{{ $title }}</caption>
                <thead><tr>
                    @if($type === 'students')<th scope="col">Student</th><th scope="col">Student number</th><th scope="col">Level</th><th scope="col">Email</th>
                    @elseif($type === 'lecturers')<th scope="col">Lecturer</th><th scope="col">Staff number</th><th scope="col">Email</th>
                    @else<th scope="col">Course</th><th scope="col">Level</th><th scope="col">Semester</th><th scope="col">Session</th><th scope="col">Lecturer</th>@if($isDeptOfficer)<th scope="col">Status</th>@endif @endif
                </tr></thead>
                <tbody>
                @foreach($records as $record)
                    <tr>
                    @if($type === 'students')<td class="font-medium text-ink"><a class="link" href="{{ route($prefix . '.students.show', $record) }}">{{ $record->user?->name }}</a></td><td class="font-mono text-xs">{{ $record->student_id }}</td><td>{{ $record->year }}00L</td><td>{{ $record->user?->email }}</td>
                    @elseif($type === 'lecturers')<td class="font-medium text-ink">{{ $record->user?->name }}</td><td class="font-mono text-xs">{{ $record->employee_id }}</td><td>{{ $record->user?->email }}</td>
                    @else<td><span class="font-mono text-xs text-ink-muted">{{ $record->code }}</span><span class="block text-ink">{{ $record->name }}</span></td><td>{{ $record->year }}00L</td><td>{{ $record->semester }}</td><td>{{ $record->academic_year ?? 'Current session' }}</td><td>@if($isHod)<form method="POST" action="{{ route('hod.courses.allocate', $record) }}" class="flex items-center gap-2">@csrf @method('PUT')<label class="sr-only" for="al-{{ $record->id }}">Lecturer for {{ $record->code }}</label><select id="al-{{ $record->id }}" name="lecturer_id" class="form-input !min-h-8"><option value="">Unassigned</option>@foreach($lecturers as $l)<option value="{{ $l->id }}" @selected($record->lecturer_id === $l->id)>{{ $l->user?->name }}</option>@endforeach</select><button class="btn-secondary btn-sm">Allocate</button></form>@else{{ $record->lecturer?->user?->name ?? 'Unassigned' }}@endif</td>@if($isDeptOfficer)<td><form method="POST" action="{{ route('department.officer.courses.status', $record) }}">@csrf<button class="btn-ghost btn-sm">{{ $record->status === 'active' ? 'Deactivate' : 'Reactivate' }}</button></form></td>@endif @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    @endif
</div>
@endsection
