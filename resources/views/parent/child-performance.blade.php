@extends('layouts.app')
@section('title', 'Child Performance · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header">
        <h1 class="page-title">{{ $student->user->name }}'s Performance</h1>
        <p class="page-subtitle">Student ID: {{ $student->student_id }} &middot; Year {{ $student->year }}</p>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="stat-card"><p class="text-sm text-secondary-500">Current GPA</p><p class="text-2xl font-bold text-primary-600 mt-1">{{ number_format($currentGPA ?? 0, 2) }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Attendance Rate</p><p class="text-2xl font-bold text-success-600 mt-1">{{ $attendanceStats['rate'] }}%</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Total Courses</p><p class="text-2xl font-bold text-info-600 mt-1">{{ $student->getCurrentEnrollments()->count() }}</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Balance Due</p><p class="text-2xl font-bold text-warning-600 mt-1">₦{{ number_format($paymentSummary['balance'], 2) }}</p></div>
    </div>
    <div class="card">
        <div class="px-6 py-4 border-b border-secondary-100"><h3 class="font-semibold">Recent Results</h3></div>
        <div class="divide-y divide-secondary-100">
            @forelse($recentResults as $result)
                <div class="px-6 py-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm text-secondary-700">{{ $result->course->name }}</p>
                        <p class="text-xs text-secondary-400">{{ $result->semester }} {{ $result->academic_year }}</p>
                    </div>
                    <span class="badge-{{ $result->getGradeColor() }}">{{ $result->grade ?? 'N/A' }}</span>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-secondary-400">No results available</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
