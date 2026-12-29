@extends('layouts.app')
@section('title', 'Timetable · ' . institution_name())
@section('content')
<x-page-header eyebrow="Academics" title="Timetable" subtitle="Weekly classes and examination sittings for {{ $year }}. Clashes for a course, lecturer, venue or student group are refused, and changes notify the lecturer and registered students.">
    <a href="#new-entry" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New entry</a>
</x-page-header>

@error('timetable')
    <div class="alert-danger mb-6" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><ul class="space-y-1">@foreach($errors->get('timetable') as $message)<li>{{ $message }}</li>@endforeach</ul></div>
@enderror

<form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5" aria-label="Filter timetable">
    <div><label class="form-label" for="f-year">Session</label><input id="f-year" name="academic_year" value="{{ $year }}" class="form-input"></div>
    <div class="lg:col-span-2"><label class="form-label" for="f-dept">Department</label><select id="f-dept" name="department_id" class="form-input"><option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(($filters['department_id'] ?? null) == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
    <div class="grid grid-cols-2 gap-3">
        <div><label class="form-label" for="f-level">Level</label><select id="f-level" name="year" class="form-input"><option value="">All</option>@foreach(range(1, 6) as $l)<option value="{{ $l }}" @selected(($filters['year'] ?? null) == $l)>{{ $l }}</option>@endforeach</select></div>
        <div><label class="form-label" for="f-sem">Semester</label><select id="f-sem" name="semester" class="form-input"><option value="">All</option><option value="1" @selected(($filters['semester'] ?? null) == '1')>1</option><option value="2" @selected(($filters['semester'] ?? null) == '2')>2</option></select></div>
    </div>
    <div class="flex items-end gap-2"><button class="btn-secondary w-full" type="submit"><x-icon name="filter" class="h-4 w-4" /> Apply</button></div>
</form>

<section aria-labelledby="week-title" class="mb-10">
    <div class="mb-3 flex items-baseline justify-between"><h2 id="week-title" class="section-title">Weekly classes</h2><span class="text-sm text-ink-muted">{{ $classCount }} {{ \Illuminate\Support\Str::plural('slot', $classCount) }}</span></div>
    @if($classCount === 0)
        <x-empty title="No classes scheduled" icon="calendar-range">Add the first slot with the form below.</x-empty>
    @else
        <div class="grid gap-3 md:grid-cols-3 xl:grid-cols-6">
            @foreach($grid as $day => $entries)
                <div class="card min-h-[8rem]">
                    <div class="flex items-center justify-between border-b border-line px-4 py-2.5"><h3 class="text-sm font-semibold text-ink">{{ $day }}</h3><span class="text-xs text-ink-muted">{{ $entries->count() }}</span></div>
                    <ul class="space-y-2 p-2.5" role="list">
                        @forelse($entries as $entry)
                            <li class="group rounded-md border border-line bg-paper/60 p-2.5 hover:border-primary-300">
                                <p class="text-[11px] font-semibold tabular-nums text-primary-700">{{ $entry->slotLabel() }}</p>
                                <p class="mt-0.5 text-sm font-semibold text-ink">{{ $entry->course?->code }}</p>
                                <p class="truncate text-xs text-ink-muted" title="{{ $entry->course?->name }}">{{ $entry->course?->name }}</p>
                                <p class="mt-1 flex items-center gap-1 text-xs text-ink-soft"><x-icon name="map-pin" class="h-3 w-3" />{{ $entry->venue }}</p>
                                <p class="flex items-center gap-1 text-xs text-ink-soft"><x-icon name="user-round" class="h-3 w-3" />{{ $entry->lecturer?->user?->name ?? 'Unassigned' }}</p>
                                <div class="mt-2 flex gap-1">
                                    <a href="{{ route('universityadmin.timetable.edit', $entry) }}" class="btn-ghost btn-sm !min-h-7 !px-2"><x-icon name="pencil" class="h-3.5 w-3.5" /><span class="sr-only">Edit {{ $entry->course?->code }} on {{ $day }}</span></a>
                                    <form method="POST" action="{{ route('universityadmin.timetable.destroy', $entry) }}" onsubmit="return confirm('Remove this slot? Registered students and the lecturer will be told.')">@csrf @method('DELETE')<button class="btn-ghost btn-sm !min-h-7 !px-2 text-danger-700" type="submit"><x-icon name="trash-2" class="h-3.5 w-3.5" /><span class="sr-only">Remove</span></button></form>
                                </div>
                            </li>
                        @empty
                            <li class="px-1 py-3 text-center text-xs text-ink-muted">Free</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    @endif
</section>

<section aria-labelledby="exam-title" class="mb-10">
    <h2 id="exam-title" class="section-title mb-3">Examination schedule</h2>
    @if($exams->isEmpty())
        <x-empty title="No examinations scheduled" icon="notebook-pen" />
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Time</th><th>Course</th><th>Venue</th><th>Invigilator</th><th class="text-right"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach($exams as $exam)
                    <tr>
                        <td class="whitespace-nowrap font-medium text-ink">{{ $exam->exam_date?->format('D j M Y') }}</td>
                        <td class="tabular-nums">{{ $exam->slotLabel() }}</td>
                        <td><span class="font-medium text-ink">{{ $exam->course?->code }}</span> {{ $exam->course?->name }}</td>
                        <td>{{ $exam->venue }}</td>
                        <td>{{ $exam->lecturer?->user?->name ?? '—' }}</td>
                        <td class="text-right"><a class="link text-sm" href="{{ route('universityadmin.timetable.edit', $exam) }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section id="new-entry" class="card scroll-mt-24" aria-labelledby="new-title">
    <div class="card-header"><h2 id="new-title" class="card-title">New timetable entry</h2></div>
    <form method="POST" action="{{ route('universityadmin.timetable.store') }}" class="card-body space-y-5">
        @csrf
        @include('admin.timetable._fields')
        <div class="flex justify-end"><button class="btn-primary" type="submit"><x-icon name="calendar-plus" class="h-4 w-4" /> Add to timetable</button></div>
    </form>
</section>
@endsection
