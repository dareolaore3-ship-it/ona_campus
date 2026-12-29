@extends('layouts.app')
@section('title', 'Attendance · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header"><div><p class="eyebrow">TEACHING · PARTICIPATION</p><h1 class="page-title">Attendance workspace</h1><p class="page-subtitle">Load a course roster, mark participation, and review attendance history.</p></div></div>
    <div class="card bg-surface-muted/60 p-5">
        <x-section-heading title="Class context" description="Choose a course and date for the attendance workflow." />
        <form method="GET" class="flex flex-wrap items-center gap-4">
            <select name="course" class="form-input w-auto">
                <option value="">All Courses</option>
                @foreach($courses as $c)
                    <option value="{{ $c->id }}" {{ request('course') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ request('date', now()->format('Y-m-d')) }}" class="form-input w-auto">
            <button type="submit" class="btn-primary btn-sm">Load attendance</button>
        </form>
    </div>
    @if($selectedCourse)
        <div class="card overflow-hidden">
            <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Mark attendance" :description="$selectedCourse->name . ' · ' . $selectedDate" /></div>
            @if($enrolledStudents->isEmpty())
                <x-campus-empty-state title="No enrolled students" description="There are no students currently enrolled in this course." icon="users" />
            @else
                <form method="POST" action="{{ route('lecturer.attendance.store') }}">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">
                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead><tr><th>Student</th><th>Student ID</th><th>Status</th><th>Remarks</th></tr></thead>
                            <tbody>
                                @foreach($enrolledStudents as $student)
                                    @php($record = $existingAttendance->get($student->id))
                                    <tr>
                                        <td>{{ $student->user->name }}</td>
                                        <td>{{ $student->student_id }}</td>
                                        <td>
                                            <select name="attendance[{{ $loop->index }}][status]" class="form-input">
                                                @foreach(['present', 'absent', 'late', 'excused'] as $status)
                                                    <option value="{{ $status }}" {{ ($record?->status ?? 'present') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="hidden" name="attendance[{{ $loop->index }}][student_id]" value="{{ $student->id }}">
                                            <input type="text" name="attendance[{{ $loop->index }}][remarks]" value="{{ $record?->remarks }}" class="form-input" placeholder="Optional remarks">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn-primary m-5">Save attendance</button>
                </form>
            @endif
        </div>
    @endif
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Attendance history" description="Previously recorded participation for your assigned courses." /></div><div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Course</th><th>Date</th><th>Status</th><th>Remarks</th></tr></thead>
                <tbody>
                    @forelse($attendance as $record)
                        <tr>
                            <td class="text-sm">{{ $record->student->user->name }}</td>
                            <td class="text-sm">{{ $record->course->name }}</td>
                            <td class="text-sm">{{ $record->date->format('M d, Y') }}</td>
                            <td><span class="badge-{{ $record->getStatusColor() }}">{{ $record->getStatusLabel() }}</span></td>
                            <td class="text-sm text-secondary-500">{{ $record->remarks ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0"><x-campus-empty-state title="No attendance records" description="Recorded participation will appear here after attendance is saved." icon="calendar" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $attendance->links() }}</div>
    </div>
</div>
@endsection
