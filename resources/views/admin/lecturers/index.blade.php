@extends('layouts.app')
@section('title', 'Lecturers · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header"><div><p class="eyebrow">ACADEMIC DIRECTORY</p><h1 class="page-title">Lecturer directory</h1><p class="page-subtitle">Review teaching staff and their departmental records.</p></div><a href="#create-lecturer" class="btn-primary btn-sm self-start">Add lecturer</a></div>
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Find a lecturer" description="Search by name, email, or department." />
            <form method="GET" class="flex flex-wrap items-center gap-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email" aria-label="Search lecturers" class="form-input min-w-[220px] flex-1">
                <select name="department" class="form-input w-auto"><option value="">All Departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" {{ request('department') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>@endforeach</select>
                <button type="submit" class="btn-primary btn-sm">Apply filters</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Lecturer</th><th>Employee ID</th><th>Department</th><th>Specialization</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($lecturers as $lecturer)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $lecturer->user->getAvatarUrl() }}" alt="" class="w-8 h-8 rounded-full object-cover">
                                    <div><p class="text-sm font-medium text-secondary-800">{{ $lecturer->user->name }}</p><p class="text-xs text-secondary-400">{{ $lecturer->user->email }}</p></div>
                                </div>
                            </td>
                            <td class="text-sm font-mono">{{ $lecturer->employee_id }}</td>
                            <td class="text-sm">{{ $lecturer->department?->name ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $lecturer->specialization ?? 'N/A' }}</td>
                            <td><span class="badge-{{ $lecturer->status == 'active' ? 'success' : 'warning' }}">{{ ucfirst($lecturer->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0"><x-campus-empty-state title="No lecturers found" description="Try another search or department filter." icon="users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $lecturers->links() }}</div>
    </div>
    <div id="create-lecturer" class="card p-6">
        <x-section-heading title="Create a lecturer record" description="Employee ID is generated automatically after submission." />
        <form method="POST" action="{{ route('universityadmin.lecturers.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @csrf
            <input name="name" value="{{ old('name') }}" class="form-input" placeholder="Full name" required>
            <input name="email" type="email" value="{{ old('email') }}" class="form-input" placeholder="Email address" required>
            <input name="phone" value="{{ old('phone') }}" class="form-input" placeholder="Phone">
            <select name="department_id" class="form-input" required><option value="">Department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select>
            <input name="password" type="password" class="form-input" placeholder="Temporary password" required>
            <input name="password_confirmation" type="password" class="form-input" placeholder="Confirm password" required>
            <select name="employment_type" class="form-input" required><option value="full_time">Full time</option><option value="part_time">Part time</option><option value="visiting">Visiting</option><option value="contract">Contract</option></select>
            <input name="joining_date" type="date" value="{{ old('joining_date') }}" class="form-input">
            <input name="qualification" value="{{ old('qualification') }}" class="form-input" placeholder="Qualification">
            <input name="specialization" value="{{ old('specialization') }}" class="form-input" placeholder="Specialization">
            <button class="btn-primary md:col-span-2" type="submit">Create Lecturer</button>
        </form>
        @if($errors->any())<div class="mt-4 text-sm text-danger-600">{{ $errors->first() }}</div>@endif
    </div>
</div>
@endsection
