@extends('layouts.app')
@section('title', 'Academic structure · ' . institution_name())
@php($breadcrumbs = ['Academics' => null])
@php($school = $institution->isSchool())
@section('content')
<x-page-header eyebrow="Academics" title="Structure, sessions and calendar" :subtitle="'How ' . $institution->name . ' is organised: ' . ($school ? 'sections, classes' : 'faculties, departments, programmes') . ', the academic year and its key dates.'">
    <a href="{{ route('universityadmin.academics.settings') }}" class="btn-secondary"><x-icon name="settings" class="h-4 w-4" /> Rules & settings</a>
    <a href="{{ route('universityadmin.grading') }}" class="btn-secondary"><x-icon name="sliders-horizontal" class="h-4 w-4" /> Grading</a>
</x-page-header>

<div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4 motion-stagger">
    <x-stat label="Current term" :value="$currentTerm?->name ?? 'Not set'" icon="calendar-check" :hint="$currentTerm ? $currentTerm->session->name . ($currentTerm->registration_open ? ' · registration open' : ' · registration closed') : 'Create a session and mark a term as current.'" />
    <x-stat :label="$school ? 'Sections' : 'Faculties'" :value="$faculties->count()" icon="landmark" />
    <x-stat label="Programmes" :value="$programmes->count()" icon="layers" />
    <x-stat label="Venues" :value="$venues->count()" icon="door-open" />
</div>

<div class="grid gap-6 xl:grid-cols-[1.35fr_1fr]">
    <section class="card" aria-labelledby="sessions-h">
        <div class="card-header"><h2 id="sessions-h" class="card-title">Academic sessions</h2></div>
        <div class="card-body space-y-5">
            @forelse($sessions as $session)
                <div class="rounded-md border border-line">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-paper/60 px-4 py-2.5">
                        <p class="font-semibold">{{ $session->name }} <span class="text-xs font-normal text-ink-muted">({{ $session->code }})</span></p>
                        @if($session->is_current)<span class="badge-success">Current session</span>@endif
                    </div>
                    <ul class="divide-y divide-line" role="list">
                        @foreach($session->terms as $term)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                <div>
                                    <p class="text-sm font-medium">{{ $term->name }} @if($term->is_current)<span class="badge-info ml-1">Current</span>@endif</p>
                                    <p class="text-xs text-ink-muted">Registration {{ $term->registration_open ? 'open' : 'closed' }}@if($term->starts_on) · {{ $term->starts_on->format('j M Y') }}–{{ $term->ends_on?->format('j M Y') }}@endif</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @unless($term->is_current)
                                        <form method="POST" action="{{ route('universityadmin.academics.terms.current', $term) }}">@csrf<button class="btn-secondary btn-sm">Make current</button></form>
                                    @endunless
                                    <form method="POST" action="{{ route('universityadmin.academics.terms.registration', $term) }}">@csrf<button class="btn-sm {{ $term->registration_open ? 'btn-ghost' : 'btn-primary' }}">{{ $term->registration_open ? 'Close registration' : 'Open registration' }}</button></form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <x-empty title="No sessions yet" icon="calendar-days">Create your first academic session below. Until then, the platform uses the calendar-year convention (e.g. {{ \App\Services\Academic\AcademicCalendar::legacyAcademicYear() }}).</x-empty>
            @endforelse

            <form method="POST" action="{{ route('universityadmin.academics.sessions.store') }}" class="fieldset">
                @csrf
                <p class="fieldset-legend">New session</p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-2"><label class="form-label" for="s-name">Name</label><input id="s-name" name="name" class="form-input" placeholder="2026/2027" value="{{ old('name') }}" required></div>
                    <div><label class="form-label" for="s-code">Code</label><input id="s-code" name="code" class="form-input" placeholder="2026-2027" pattern="\d{4}-\d{4}" value="{{ old('code') }}" required></div>
                    <div><label class="form-label" for="s-terms">{{ $school ? 'Terms' : 'Semesters' }}</label><select id="s-terms" name="terms" class="form-input"><option value="2" @selected(! $school)>2</option><option value="3" @selected($school)>3</option><option value="1">1</option></select></div>
                    <div class="flex items-end"><button class="btn-primary w-full">Create</button></div>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><label class="form-label" for="s-start">Starts</label><input id="s-start" type="date" name="starts_on" class="form-input"></div>
                    <div><label class="form-label" for="s-end">Ends</label><input id="s-end" type="date" name="ends_on" class="form-input"></div>
                </div>
            </form>
        </div>
    </section>

    <section class="card" aria-labelledby="cal-h">
        <div class="card-header"><h2 id="cal-h" class="card-title">Academic calendar</h2></div>
        <div class="card-body">
            <ol class="space-y-3" role="list">
                @forelse($calendar as $entry)
                    <li class="flex items-start gap-3">
                        <span class="flex w-12 shrink-0 flex-col items-center rounded-md border border-line bg-paper py-1 text-center" aria-hidden="true"><span class="text-[10px] font-semibold uppercase text-accent-600">{{ $entry->starts_on->format('M') }}</span><span class="font-display text-lg font-semibold leading-none">{{ $entry->starts_on->format('d') }}</span></span>
                        <div class="min-w-0 flex-1"><p class="text-sm font-medium">{{ $entry->title }}</p><p class="text-xs text-ink-muted">{{ \App\Models\CalendarEntry::CATEGORIES[$entry->category] ?? $entry->category }}@if($entry->ends_on) · until {{ $entry->ends_on->format('j M') }}@endif · {{ \App\Models\CalendarEntry::AUDIENCES[$entry->audience ?? 'everyone'] ?? '' }}@if($entry->is_public) · public @endif</p></div>
                        <form method="POST" action="{{ route('universityadmin.academics.calendar.destroy', $entry) }}">@csrf @method('DELETE')<button class="btn-ghost btn-sm" aria-label="Remove {{ $entry->title }}"><x-icon name="trash-2" class="h-4 w-4" /></button></form>
                    </li>
                @empty
                    <li class="text-sm text-ink-muted">No dates yet.</li>
                @endforelse
            </ol>
            <form method="POST" action="{{ route('universityadmin.academics.calendar.store') }}" class="mt-5 space-y-3 border-t border-line pt-5">
                @csrf
                <div><label class="form-label" for="c-title">Title</label><input id="c-title" name="title" class="form-input" required placeholder="Course registration deadline"></div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div><label class="form-label" for="c-cat">Type</label><select id="c-cat" name="category" class="form-input">@foreach(\App\Models\CalendarEntry::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div><label class="form-label" for="c-start">From</label><input id="c-start" type="date" name="starts_on" class="form-input" required></div>
                    <div><label class="form-label" for="c-end">To</label><input id="c-end" type="date" name="ends_on" class="form-input"></div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="form-label" for="c-aud">Who sees it</label><select id="c-aud" name="audience" class="form-input">@foreach(\App\Models\CalendarEntry::AUDIENCES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div><label class="form-label" for="c-note">Note (optional)</label><input id="c-note" name="description" class="form-input" maxlength="500"></div>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_public" value="1" class="form-check"> Also show on the public website (never for staff-only dates)</label>
                <button class="btn-secondary">Add date</button>
            </form>
        </div>
    </section>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <section class="card" aria-labelledby="fac-h">
        <div class="card-header"><h2 id="fac-h" class="card-title">{{ $school ? 'Sections' : 'Faculties & schools' }} → departments</h2></div>
        <div class="card-body space-y-4">
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Department</th><th>{{ $school ? 'Section' : 'Faculty' }}</th></tr></thead><tbody>
                @forelse($departments as $department)
                    <tr><td class="font-medium text-ink">{{ $department->name }}</td><td>
                        <form method="POST" action="{{ route('universityadmin.academics.departments.faculty', $department) }}" class="flex gap-2">@csrf @method('PUT')
                            <label class="sr-only" for="dep-{{ $department->id }}">{{ $school ? 'Section' : 'Faculty' }} for {{ $department->name }}</label>
                            <select id="dep-{{ $department->id }}" name="faculty_id" class="form-input !min-h-8 !py-1"><option value="">—</option>@foreach($faculties as $f)<option value="{{ $f->id }}" @selected($department->faculty_id === $f->id)>{{ $f->name }}</option>@endforeach</select>
                            <button class="btn-ghost btn-sm">Save</button>
                        </form></td></tr>
                @empty
                    <tr><td colspan="2" class="text-center text-ink-muted">Add departments under <a class="link" href="{{ route('universityadmin.departments') }}">Departments</a>.</td></tr>
                @endforelse
            </tbody></table></div>
            <form method="POST" action="{{ route('universityadmin.academics.faculties.store') }}" class="grid gap-3 sm:grid-cols-[1fr_8rem_auto]">@csrf
                <div><label class="form-label" for="f-name">New {{ $school ? 'section' : 'faculty' }}</label><input id="f-name" name="name" class="form-input" required placeholder="{{ $school ? 'Senior Secondary' : 'Faculty of Science' }}"></div>
                <div><label class="form-label" for="f-code">Code</label><input id="f-code" name="code" class="form-input" placeholder="SCI"></div>
                <div class="flex items-end"><button class="btn-primary">Add</button></div>
            </form>
        </div>
    </section>

    <section class="card" aria-labelledby="prog-h">
        <div class="card-header"><h2 id="prog-h" class="card-title">Programmes {{ $school ? '/ classes of study' : '' }}</h2></div>
        <div class="card-body space-y-4">
            <ul class="divide-y divide-line" role="list">
                @forelse($programmes as $programme)
                    <li class="py-3" x-data="{ edit: false }">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div><p class="text-sm font-medium">{{ $programme->name }} <span class="text-xs text-ink-muted">{{ $programme->code }}</span></p><p class="text-xs text-ink-muted">{{ $programme->award ?: 'Award not set' }} · {{ $programme->duration_years }} yr · {{ $programme->department?->name ?? 'No department' }} · {{ $programme->students_count }} students</p></div>
                            <div class="flex items-center gap-2">@if($programme->admissions_open)<span class="badge-accent">Admitting</span>@endif <button type="button" class="btn-ghost btn-sm" @click="edit = !edit" :aria-expanded="edit.toString()">Edit</button></div>
                        </div>
                        <form x-cloak x-show="edit" method="POST" action="{{ route('universityadmin.academics.programmes.update', $programme) }}" class="mt-3 grid gap-3 rounded-md bg-paper p-3 sm:grid-cols-2">@csrf @method('PUT')
                            <input name="name" class="form-input" value="{{ $programme->name }}" aria-label="Name" required>
                            <select name="department_id" class="form-input" aria-label="Department"><option value="">No department</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($programme->department_id === $d->id)>{{ $d->name }}</option>@endforeach</select>
                            <input name="award" class="form-input" value="{{ $programme->award }}" aria-label="Award" placeholder="B.Sc.">
                            <input name="duration_years" type="number" min="1" max="8" class="form-input" value="{{ $programme->duration_years }}" aria-label="Duration in years">
                            <textarea name="description" class="form-input sm:col-span-2" rows="2" aria-label="Description">{{ $programme->description }}</textarea>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="admissions_open" value="1" class="form-check" @checked($programme->admissions_open)> Accepting applications</label>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="form-check" @checked($programme->is_active)> Active</label>
                            <button class="btn-primary btn-sm sm:col-span-2 sm:justify-self-start">Save programme</button>
                        </form>
                    </li>
                @empty
                    <li class="py-3 text-sm text-ink-muted">No programmes yet.</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('universityadmin.academics.programmes.store') }}" class="fieldset">@csrf
                <p class="fieldset-legend">New programme</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="form-label" for="p-name">Name</label><input id="p-name" name="name" class="form-input" required placeholder="Computer Science"></div>
                    <div><label class="form-label" for="p-code">Code</label><input id="p-code" name="code" class="form-input" required placeholder="CSC"></div>
                    <div><label class="form-label" for="p-dept">Department</label><select id="p-dept" name="department_id" class="form-input"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div class="grid grid-cols-2 gap-3"><div><label class="form-label" for="p-award">Award</label><input id="p-award" name="award" class="form-input" placeholder="B.Sc."></div><div><label class="form-label" for="p-dur">Years</label><input id="p-dur" name="duration_years" type="number" min="1" max="8" value="4" class="form-input" required></div></div>
                </div>
                <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="admissions_open" value="1" class="form-check"> Accepting applications</label>
                <button class="btn-primary mt-4">Add programme</button>
            </form>
        </div>
    </section>
</div>

<section class="card mt-6" aria-labelledby="venue-h">
    <div class="card-header"><h2 id="venue-h" class="card-title">Venues</h2><p class="text-xs text-ink-muted">Used by the timetable's clash detection.</p></div>
    <div class="card-body">
        <div class="flex flex-wrap gap-2">@forelse($venues as $venue)<span class="badge-secondary">{{ $venue->name }}@if($venue->capacity) · {{ $venue->capacity }}@endif</span>@empty<span class="text-sm text-ink-muted">No venues recorded.</span>@endforelse</div>
        <form method="POST" action="{{ route('universityadmin.academics.venues.store') }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_9rem_auto]">@csrf
            <div><label class="form-label" for="v-name">Venue</label><input id="v-name" name="name" class="form-input" required placeholder="Lecture Theatre 2"></div>
            <div><label class="form-label" for="v-cap">Capacity</label><input id="v-cap" name="capacity" type="number" min="1" class="form-input"></div>
            <div class="flex items-end"><button class="btn-secondary">Add venue</button></div>
        </form>
    </div>
</section>
@endsection
