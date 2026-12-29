@extends('layouts.app')
@section('title', 'Attendance Overview · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header"><div><p class="eyebrow">ACADEMIC PARTICIPATION</p><h1 class="page-title">Attendance overview</h1><p class="page-subtitle">Monitor attendance records across the university.</p></div></div>
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card"><p class="text-sm text-secondary-500">Present</p><p class="text-2xl font-bold text-success-600 mt-1">{{ $stats['present'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Absent</p><p class="text-2xl font-bold text-danger-600 mt-1">{{ $stats['absent'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Late</p><p class="text-2xl font-bold text-warning-600 mt-1">{{ $stats['late'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Excused</p><p class="text-2xl font-bold text-info-600 mt-1">{{ $stats['excused'] }}</p></div>
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Attendance records" description="Recent attendance events supplied by the academic records system." /></div><div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Course</th><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($attendance as $record)
                        <tr>
                            <td class="text-sm">{{ $record->student->user->name }}</td>
                            <td class="text-sm">{{ $record->course->name }}</td>
                            <td class="text-sm">{{ $record->date->format('M d, Y') }}</td>
                            <td><span class="badge-{{ $record->getStatusColor() }}">{{ $record->getStatusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-0"><x-campus-empty-state title="No attendance records" description="Attendance activity will appear here as participation is recorded." icon="calendar" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $attendance->links() }}</div>
    </div>
</div>
@endsection
