@extends('layouts.app')
@section('title', 'Students · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header"><div><p class="eyebrow">ACADEMIC RECORDS</p><h1 class="page-title">Student records</h1><p class="page-subtitle">Search enrolled students and review their current academic context.</p></div><a href="#create-student" class="btn-primary btn-sm self-start">Add student</a></div>
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Find a student" description="Use the available academic filters to narrow the directory." /><form method="GET" class="flex flex-wrap items-center gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email or student ID" aria-label="Search students" class="form-input min-w-[220px] flex-1">
                <select name="department" class="form-input w-auto"><option value="">All Departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department') == $d->id)>{{ $d->name }}</option>@endforeach</select>
                <select name="year" class="form-input w-auto"><option value="">All Levels</option>@foreach(range(1, 6) as $year)<option value="{{ $year }}" @selected(request('year') == $year)>{{ $year }}00L</option>@endforeach</select>
                <select name="course" class="form-input w-auto"><option value="">All Current Courses</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected(request('course') == $course->id)>{{ $course->code }} — {{ $course->name }}</option>@endforeach</select>
                <button type="submit" class="btn-primary btn-sm">Apply filters</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Student</th><th>ID</th><th>Department</th><th>Level</th><th>Current Courses</th><th>Status</th><th>CGPA</th></tr></thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $student->user->getAvatarUrl() }}" alt="" class="w-8 h-8 rounded-full object-cover">
                                    <div><p class="text-sm font-medium text-secondary-800">{{ $student->user->name }}</p><p class="text-xs text-secondary-400">{{ $student->user->email }}</p></div>
                                </div>
                            </td>
                            <td class="text-sm font-mono">{{ $student->student_id }}</td>
                            <td class="text-sm">{{ $student->department?->name ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $student->year }}00L</td>
                            <td class="text-sm"><div class="flex flex-wrap gap-1">@forelse($student->enrollments->where('semester', $student->semester) as $enrollment)<span class="badge-info">{{ $enrollment->course?->code ?? $enrollment->course?->name }}</span>@empty<span class="text-secondary-400">None</span>@endforelse</div></td>
                            <td><span class="badge-{{ $student->enrollment_status == 'active' ? 'success' : 'warning' }}">{{ ucfirst($student->enrollment_status) }}</span></td>
                            <td class="text-sm">{{ $student->cgpa !== null ? number_format((float) $student->cgpa, 2) : 'N/A' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-0"><x-campus-empty-state title="No students found" description="Try adjusting the search or academic filters to find student records." icon="users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $students->links() }}</div>
    </div>
    <div id="create-student" class="card p-6">
        <x-section-heading title="Create a student record" description="Student ID is generated automatically after submission." />
        <form method="POST" action="{{ route('universityadmin.students.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @csrf
            <input name="name" value="{{ old('name') }}" class="form-input" placeholder="Full name" required>
            <input name="email" type="email" value="{{ old('email') }}" class="form-input" placeholder="Email address" required>
            <input name="phone" value="{{ old('phone') }}" class="form-input" placeholder="Phone">
            <select name="department_id" class="form-input" required><option value="">Department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select>
            <input name="password" type="password" class="form-input" placeholder="Temporary password" required>
            <input name="password_confirmation" type="password" class="form-input" placeholder="Confirm password" required>
            <select name="year" class="form-input" required><option value="">Level</option>@foreach(range(1,6) as $year)<option value="{{ $year }}">{{ $year }}00</option>@endforeach</select>
            <select name="semester" class="form-input" required><option value="">Semester</option><option value="1">First</option><option value="2">Second</option><option value="3">Third</option></select>
            <input name="enrollment_date" type="date" value="{{ old('enrollment_date') }}" class="form-input">
            <button class="btn-primary md:col-span-2" type="submit">Create Student</button>
        </form>
        @if($errors->any())<div class="mt-4 text-sm text-danger-600">{{ $errors->first() }}</div>@endif
    </div>
</div>
@endsection
