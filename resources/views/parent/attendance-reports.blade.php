@extends('layouts.app')
@section('title', 'Attendance Reports · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Attendance Reports</h1><p class="page-subtitle">Monitor your child's attendance</p></div>
    <div class="card p-5 mb-6">
        <form method="GET" class="flex items-center gap-4">
            <label class="form-label mb-0">Select Child:</label>
            <select name="student_id" class="form-input w-auto" onchange="this.form.submit()">
                <option value="">Choose...</option>
                @foreach($children as $child)
                    <option value="{{ $child->id }}" {{ request('student_id') == $child->id ? 'selected' : '' }}>{{ $child->user->name }}</option>
                @endforeach
            </select>
        </form>
    </div>
    @if($student)
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="stat-card"><p class="text-sm text-secondary-500">Total Classes</p><p class="text-2xl font-bold mt-1">{{ $attendanceStats['total'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Present</p><p class="text-2xl font-bold text-success-600 mt-1">{{ $attendanceStats['present'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Absent</p><p class="text-2xl font-bold text-danger-600 mt-1">{{ $attendanceStats['absent'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Rate</p><p class="text-2xl font-bold text-primary-600 mt-1">{{ $attendanceStats['rate'] }}%</p></div>
    </div>
    <div class="card mt-6 overflow-x-auto"><div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Attendance history" description="Recorded attendance for the selected approved child." /></div><table class="data-table"><thead><tr><th>Date</th><th>Course</th><th>Lecturer</th><th>Status</th><th>Remarks</th></tr></thead><tbody>@forelse($attendance as $record)<tr><td>{{ $record->date?->format('M d, Y') ?? 'N/A' }}</td><td>{{ $record->course?->code }} · {{ $record->course?->name ?? 'N/A' }}</td><td>{{ $record->lecturer?->user?->name ?? 'N/A' }}</td><td><span class="badge-{{ $record->getStatusColor() }}">{{ $record->getStatusLabel() }}</span></td><td>{{ $record->remarks ?? '—' }}</td></tr>@empty<tr><td colspan="5" class="py-8 text-center text-secondary-400">No attendance records are available for this child.</td></tr>@endforelse</tbody></table><div class="p-4">{{ $attendance->links() }}</div></div>
    @else
    <div class="card p-8 text-center text-secondary-400">Select a child to view attendance reports</div>
    @endif
</div>
@endsection
