@extends('layouts.app')
@section('title', 'Lecturers · ' . institution_name())
@php $filtered = collect(request()->only(['search', 'department']))->filter()->isNotEmpty(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="People" title="Lecturers" :subtitle="number_format($lecturers->total()) . ' ' . \Illuminate\Support\Str::plural('lecturer', $lecturers->total()) . ($filtered ? ' match these filters' : ' on record')">
        <a href="#create-lecturer" class="btn-primary"><x-icon name="user-plus" class="h-4 w-4" /> Add lecturer</a>
    </x-page-header>

    <form method="GET" class="grid gap-3 sm:grid-cols-[1.4fr_1fr_auto] sm:items-end" role="search" aria-label="Filter lecturers">
        <div><label for="search" class="form-label">Search</label><input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Name or email" class="form-input"></div>
        <div><label for="department" class="form-label">Department</label><select id="department" name="department" class="form-input"><option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div class="flex gap-2"><button type="submit" class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if($filtered)<a href="{{ route('universityadmin.lecturers') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($lecturers->isEmpty())
        <div class="card"><div class="card-body"><x-empty :title="$filtered ? 'No lecturers match these filters' : 'No lecturers yet'" icon="users">{{ $filtered ? 'Try another name or clear the filters.' : 'Add your first lecturer below, then allocate courses to them.' }}</x-empty></div></div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Lecturers</caption>
                <thead><tr><th scope="col">Lecturer</th><th scope="col">Staff ID</th><th scope="col">Department</th><th scope="col">Specialisation</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach($lecturers as $lecturer)
                        <tr>
                            <td><span class="font-medium text-ink">{{ $lecturer->user?->name }}</span><span class="block text-xs text-ink-muted">{{ $lecturer->user?->email }}</span></td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $lecturer->employee_id }}</td>
                            <td>{{ $lecturer->department?->name ?? '—' }}</td>
                            <td>{{ $lecturer->specialization ?: '—' }}</td>
                            <td><x-status-badge :status="$lecturer->status ?? 'active'" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $lecturers->links() }}
    @endif

    <section id="create-lecturer" class="card scroll-mt-24" aria-labelledby="create-lecturer-h">
        <div class="card-header"><h2 id="create-lecturer-h" class="card-title">Add a lecturer</h2><span class="text-xs text-ink-muted">The staff ID is generated on save</span></div>
        <form method="POST" action="{{ route('universityadmin.lecturers.store') }}" class="card-body space-y-5">
            @csrf
            @if($errors->any())<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>The lecturer was not created. Check the fields below.</span></div>@endif
            <div class="field-grid lg:grid-cols-3">
                <div><label class="form-label" for="l-name">Full name</label><x-text-input id="l-name" name="name" :value="old('name')" required autocomplete="off" /><x-input-error :messages="$errors->get('name')" /></div>
                <div><label class="form-label" for="l-email">Email</label><x-text-input id="l-email" type="email" name="email" :value="old('email')" required autocomplete="off" /><x-input-error :messages="$errors->get('email')" /></div>
                <div><label class="form-label" for="l-phone">Phone <span class="font-normal text-ink-muted">(optional)</span></label><x-text-input id="l-phone" type="tel" name="phone" :value="old('phone')" /><x-input-error :messages="$errors->get('phone')" /></div>
                <div><label class="form-label" for="l-dept">Department</label><select id="l-dept" name="department_id" class="form-input" required><option value="">Choose…</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select><x-input-error :messages="$errors->get('department_id')" /></div>
                <div><label class="form-label" for="l-type">Employment type</label><select id="l-type" name="employment_type" class="form-input" required>@foreach(['full_time' => 'Full time', 'part_time' => 'Part time', 'visiting' => 'Visiting', 'contract' => 'Contract'] as $v => $l)<option value="{{ $v }}" @selected(old('employment_type', 'full_time') === $v)>{{ $l }}</option>@endforeach</select><x-input-error :messages="$errors->get('employment_type')" /></div>
                <div><label class="form-label" for="l-join">Joining date <span class="font-normal text-ink-muted">(optional)</span></label><x-text-input id="l-join" type="date" name="joining_date" :value="old('joining_date')" /><x-input-error :messages="$errors->get('joining_date')" /></div>
                <div><label class="form-label" for="l-qual">Qualification <span class="font-normal text-ink-muted">(optional)</span></label><x-text-input id="l-qual" name="qualification" :value="old('qualification')" placeholder="e.g. PhD Computer Science" /></div>
                <div><label class="form-label" for="l-spec">Specialisation <span class="font-normal text-ink-muted">(optional)</span></label><x-text-input id="l-spec" name="specialization" :value="old('specialization')" /></div>
                <div class="hidden lg:block" aria-hidden="true"></div>
                <div><label class="form-label" for="l-pw">Temporary password</label><x-text-input id="l-pw" type="password" name="password" required autocomplete="new-password" minlength="8" /><x-input-error :messages="$errors->get('password')" /></div>
                <div><label class="form-label" for="l-pw2">Confirm password</label><x-text-input id="l-pw2" type="password" name="password_confirmation" required autocomplete="new-password" /></div>
            </div>
            <button class="btn-primary" type="submit">Create lecturer</button>
        </form>
    </section>
</div>
@endsection
