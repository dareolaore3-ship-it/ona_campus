@extends('layouts.app')
@section('title', 'Courses · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div><p class="eyebrow">ACADEMIC CATALOGUE</p><h1 class="page-title">Course catalogue</h1><p class="page-subtitle">Manage courses, assignments, credits, and academic delivery.</p></div>
        <a href="#create-course" class="btn-primary btn-sm self-start">Add course</a>
    </div>
    <div class="card">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Course records" description="Review the current catalogue and assigned teaching context." /></div><div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Course</th><th>Code</th><th>Department</th><th>Level/Semester</th><th>Session</th><th>Lecturer</th><th>Credits</th><th>Students</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($courses as $course)
                        <tr>
                            <td class="text-sm font-medium text-secondary-800">{{ $course->name }}</td>
                            <td class="text-sm">{{ $course->code ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $course->department?->name ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $course->year }} / {{ $course->semester }}</td>
                            <td class="text-sm">{{ $course->academic_year ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $course->lecturer?->user?->name ?? 'Unassigned' }}</td>
                            <td class="text-sm">{{ $course->credits }}</td>
                            <td class="text-sm">{{ $course->getEnrolledStudentsCount() }}</td>
                            <td><span class="badge-{{ $course->getStatusColor() }}">{{ ucfirst($course->status) }}</span></td>
                            <td><a class="text-primary-600 hover:underline" href="{{ route('universityadmin.courses.edit', $course) }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="p-0"><x-campus-empty-state title="No courses found" description="Course records will appear here when they are available." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $courses->links() }}</div>
    </div>
    <div id="create-course" class="card p-6"><x-section-heading title="Create a course record" description="Add the course to the academic catalogue using the existing course fields." /><form method="POST" action="{{ route('universityadmin.courses.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2">@csrf
        <input name="name" class="form-input" placeholder="Course title" required><input name="code" class="form-input" placeholder="Course code">
        <select name="department_id" class="form-input" required><option value="">Department</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
        <select name="programme_id" class="form-input" aria-label="Programme (optional)"><option value="">Programme (optional)</option>@foreach($programmes ?? [] as $programme)<option value="{{ $programme->id }}">{{ $programme->name }}</option>@endforeach</select>
        <select name="lecturer_id" class="form-input"><option value="">Unassigned</option>@foreach($lecturers as $lecturer)<option value="{{ $lecturer->id }}">{{ $lecturer->user->name }} — {{ $lecturer->employee_id }}</option>@endforeach</select>
        <select name="year" class="form-input" required><option value="">Level</option>@foreach(range(1,6) as $year)<option value="{{ $year }}">{{ $year }}00</option>@endforeach</select><select name="semester" class="form-input" required><option value="">Semester</option><option value="1">First</option><option value="2">Second</option><option value="3">Third</option></select>
        <input name="credits" type="number" min="1" max="20" class="form-input" placeholder="Credit units" required><input name="academic_year" class="form-input" placeholder="Academic session e.g. 2026-2027" pattern="\d{4}-\d{4}" required>
        <select name="type" class="form-input" required><option value="core">Core</option><option value="elective">Elective</option><option value="practical">Practical</option><option value="theory">Theory</option></select><input name="hours_per_week" type="number" min="1" max="40" class="form-input" placeholder="Hours per week" value="3" required>
        <textarea name="description" class="form-input md:col-span-2" placeholder="Description"></textarea><button class="btn-primary md:col-span-2" type="submit">Create Course</button>
    </form></div>
</div>
@endsection
