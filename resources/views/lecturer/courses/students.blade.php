@extends('layouts.app')
@section('title', 'Course Students · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header">
        <h1 class="page-title">{{ $course->name }}</h1>
        <p class="page-subtitle">Enrolled students &middot; {{ $enrollments->count() }} total</p>
    </div>
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Student ID</th><th>Enrollment Date</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($enrollments as $enrollment)
                        <tr>
                            <td class="text-sm">{{ $enrollment->student->user->name }}</td>
                            <td class="text-sm font-mono">{{ $enrollment->student->student_id }}</td>
                            <td class="text-sm">{{ $enrollment->enrollment_date?->format('M d, Y') ?? 'N/A' }}</td>
                            <td><span class="badge-success text-[10px]">{{ ucfirst($enrollment->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-8 text-secondary-400">No students are currently enrolled in this course.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
