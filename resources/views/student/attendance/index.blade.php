@extends('layouts.app')
@section('title', 'Attendance · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header"><div><p class="eyebrow">ACADEMIC PARTICIPATION</p><h1 class="page-title">Attendance record</h1><p class="page-subtitle">Review your recorded participation across courses.</p></div></div>
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card"><p class="text-sm text-secondary-500">Total</p><p class="text-2xl font-bold mt-1">{{ $stats['total'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Present</p><p class="text-2xl font-bold text-success-600 mt-1">{{ $stats['present'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Absent</p><p class="text-2xl font-bold text-danger-600 mt-1">{{ $stats['absent'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Rate</p><p class="text-2xl font-bold text-primary-600 mt-1">{{ $stats['rate'] }}%</p></div>
    </div>
    <div class="card p-5">
        <form method="GET" action="{{ route('student.attendance') }}" class="grid gap-4 md:grid-cols-[1fr_180px_auto] md:items-end">
            <div>
                <label for="attendance-course" class="form-label">Course</label>
                <select id="attendance-course" name="course" class="form-input">
                    <option value="">All current courses</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" @selected($selectedCourse === $course->id)>{{ $course->code }} · {{ $course->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="attendance-month" class="form-label">Month</label>
                <select id="attendance-month" name="month" class="form-input">
                    <option value="">All months</option>
                    @foreach(range(1, 12) as $month)
                        <option value="{{ $month }}" @selected($selectedMonth === $month)>{{ date('F', mktime(0, 0, 0, $month, 1)) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary">Apply filters</button>
        </form>
        <p class="mt-3 text-xs text-secondary-500">Showing attendance for your current enrolled courses in {{ $academicYear }}.</p>
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Attendance history" description="Course attendance supplied by the academic records system." /></div><div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Course</th><th>Status</th><th>Remarks</th></tr></thead>
                <tbody>
                    @forelse($attendance as $record)
                        <tr>
                            <td class="text-sm">{{ $record->date->format('M d, Y') }}</td>
                            <td class="text-sm">{{ $record->course->name ?? 'N/A' }}</td>
                            <td><span class="badge-{{ $record->getStatusColor() }}">{{ $record->getStatusLabel() }}</span></td>
                            <td class="text-sm text-secondary-500">{{ $record->remarks ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-0"><x-campus-empty-state title="No attendance records" description="Attendance will appear here as your lecturers record participation." icon="calendar" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $attendance->links() }}</div>
    </div>
</div>
@endsection
