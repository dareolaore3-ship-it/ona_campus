@extends('layouts.app')
@section('title', 'Students · ' . institution_name())
@php $filtered = request()->hasAny(['search', 'department', 'year', 'course']) && collect(request()->only(['search', 'department', 'year', 'course']))->filter()->isNotEmpty(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="People" title="Students" :subtitle="number_format($students->total()) . ' ' . \Illuminate\Support\Str::plural('student', $students->total()) . ($filtered ? ' match these filters' : ' on record')">
        <a href="#create-student" class="btn-primary"><x-icon name="user-plus" class="h-4 w-4" /> Add student</a>
    </x-page-header>

    <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_.7fr_1fr_auto] lg:items-end" role="search" aria-label="Filter students">
        <div><label for="search" class="form-label">Search</label><input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Name, email or student ID" class="form-input"></div>
        <div><label for="department" class="form-label">Department</label><select id="department" name="department" class="form-input"><option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div><label for="year" class="form-label">Level</label><select id="year" name="year" class="form-input"><option value="">All</option>@foreach(range(1, 6) as $year)<option value="{{ $year }}" @selected(request('year') == $year)>{{ $year }}00</option>@endforeach</select></div>
        <div><label for="course" class="form-label">Registered for</label><select id="course" name="course" class="form-input"><option value="">Any course</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected(request('course') == $course->id)>{{ $course->code }} · {{ $course->name }}</option>@endforeach</select></div>
        <div class="flex gap-2"><button type="submit" class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if($filtered)<a href="{{ route('universityadmin.students') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($students->isEmpty())
        <div class="card"><div class="card-body"><x-empty :title="$filtered ? 'No students match these filters' : 'No students yet'" icon="graduation-cap">@if($filtered)Try a different name or clear the filters.@else Add a student below, or enrol admitted applicants from <a class="link" href="{{ route('registry.admissions') }}">Admissions</a>.@endif</x-empty></div></div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Students</caption>
                <thead><tr><th scope="col">Student</th><th scope="col">Student number</th><th scope="col">Department</th><th scope="col">Level</th><th scope="col">Registered courses</th><th scope="col">Status</th><th scope="col" class="num">CGPA</th></tr></thead>
                <tbody>
                    @foreach($students as $student)
                        <tr>
                            <td><a href="{{ route('registry.students.show', $student) }}" class="font-medium text-ink hover:underline">{{ $student->user?->name }}</a><span class="block text-xs text-ink-muted">{{ $student->user?->email }}</span></td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $student->student_id }}</td>
                            <td>{{ $student->department?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap">{{ $student->year }}00L</td>
                            <td><div class="flex flex-wrap gap-1">@forelse($student->enrollments->where('semester', $student->semester) as $enrollment)<span class="badge-info">{{ $enrollment->course?->code ?? $enrollment->course?->name }}</span>@empty<span class="text-ink-muted">None</span>@endforelse</div></td>
                            <td><x-status-badge :status="$student->enrollment_status" /></td>
                            <td class="num">{{ $student->cgpa !== null ? number_format((float) $student->cgpa, 2) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $students->links() }}
    @endif

    <section id="create-student" class="card scroll-mt-24" aria-labelledby="create-student-h">
        <div class="card-header"><h2 id="create-student-h" class="card-title">Add a student</h2><span class="text-xs text-ink-muted">The student number is generated on save</span></div>
        <form method="POST" action="{{ route('universityadmin.students.store') }}" class="card-body space-y-5">
            @csrf
            @if($errors->any())<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>The student was not created. Check the fields below.</span></div>@endif
            <div class="field-grid lg:grid-cols-3">
                <div><label class="form-label" for="s-name">Full name</label><x-text-input id="s-name" name="name" :value="old('name')" required autocomplete="off" /><x-input-error :messages="$errors->get('name')" /></div>
                <div><label class="form-label" for="s-email">Email</label><x-text-input id="s-email" type="email" name="email" :value="old('email')" required autocomplete="off" /><x-input-error :messages="$errors->get('email')" /></div>
                <div><label class="form-label" for="s-phone">Phone <span class="font-normal text-ink-muted">(optional)</span></label><x-text-input id="s-phone" type="tel" name="phone" :value="old('phone')" /><x-input-error :messages="$errors->get('phone')" /></div>
                <div><label class="form-label" for="s-dept">Department</label><select id="s-dept" name="department_id" class="form-input" required><option value="">Choose…</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select><x-input-error :messages="$errors->get('department_id')" /></div>
                <div><label class="form-label" for="s-year">Level</label><select id="s-year" name="year" class="form-input" required><option value="">Choose…</option>@foreach(range(1,6) as $year)<option value="{{ $year }}" @selected(old('year') == $year)>{{ $year }}00</option>@endforeach</select><x-input-error :messages="$errors->get('year')" /></div>
                <div><label class="form-label" for="s-sem">Semester</label><select id="s-sem" name="semester" class="form-input" required><option value="">Choose…</option>@foreach(['1' => 'First', '2' => 'Second', '3' => 'Third'] as $v => $l)<option value="{{ $v }}" @selected(old('semester') == $v)>{{ $l }}</option>@endforeach</select><x-input-error :messages="$errors->get('semester')" /></div>
                <div><label class="form-label" for="s-date">Enrolment date <span class="font-normal text-ink-muted">(optional)</span></label><x-text-input id="s-date" type="date" name="enrollment_date" :value="old('enrollment_date')" /><x-input-error :messages="$errors->get('enrollment_date')" /></div>
                <div><label class="form-label" for="s-pw">Temporary password</label><x-text-input id="s-pw" type="password" name="password" required autocomplete="new-password" minlength="8" /><x-input-error :messages="$errors->get('password')" /></div>
                <div><label class="form-label" for="s-pw2">Confirm password</label><x-text-input id="s-pw2" type="password" name="password_confirmation" required autocomplete="new-password" /></div>
            </div>
            <p class="form-help">Share the temporary password privately; the student can change it from their profile.</p>
            <button class="btn-primary" type="submit">Create student</button>
        </form>
    </section>
</div>
@endsection
