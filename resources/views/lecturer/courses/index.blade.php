@extends('layouts.app')
@section('title', 'My Courses · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">My Courses</h1><p class="page-subtitle">Courses you are teaching</p></div>
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Course</th><th>Code</th><th>Department</th><th>Level/Semester</th><th>Session</th><th>Credits</th><th>Students</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($courses as $course)
                        <tr>
                            <td class="text-sm font-medium text-secondary-800">{{ $course->name }}</td>
                            <td class="text-sm">{{ $course->code }}</td>
                            <td class="text-sm">{{ $course->department?->name ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $course->year }} / {{ $course->semester }}</td><td class="text-sm">{{ $course->academic_year ?? 'N/A' }}</td><td class="text-sm">{{ $course->credits }}</td>
                            <td class="text-sm">{{ $course->enrollments_count ?? 0 }}</td>
                            <td><a href="{{ route('lecturer.courses.students', $course) }}" class="text-primary-600 text-sm hover:underline">View Students</a> · <a href="{{ route('lecturer.attendance', ['course' => $course->id]) }}" class="text-primary-600 text-sm hover:underline">Attendance</a> · <a href="{{ route('lecturer.results', ['course' => $course->id]) }}" class="text-primary-600 text-sm hover:underline">Results</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-8 text-secondary-400">No courses have been assigned to you yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $courses->links() }}</div>
    </div>
</div>
@endsection
