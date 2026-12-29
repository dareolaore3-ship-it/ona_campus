@extends('layouts.app')
@section('title', 'GPA Analytics · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">GPA Analytics</h1><p class="page-subtitle">Track your academic performance</p></div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-6">
            <h3 class="font-semibold text-secondary-800 mb-4">Current GPA</h3>
            <div class="text-center">
                <p class="text-5xl font-bold text-gradient">{{ number_format($currentGPA ?? 0, 2) }}</p>
                <p class="text-sm text-secondary-500 mt-2">out of 4.00</p>
            </div>
        </div>
        <div class="card p-6"><h3 class="font-semibold text-secondary-800 mb-4">CGPA</h3><p class="text-4xl font-bold text-gradient">{{ $academicPerformance['cgpa'] !== null ? number_format($academicPerformance['cgpa'], 2) : 'N/A' }}</p><p class="text-sm text-secondary-500 mt-2">{{ $academicPerformance['academic_status'] }}</p></div>
        <div class="card p-6"><h3 class="font-semibold text-secondary-800 mb-4">Courses</h3><p class="text-sm">{{ $academicPerformance['registered_courses'] }} registered</p><p class="text-sm text-success-600">{{ $academicPerformance['passed_courses'] }} passed</p><p class="text-sm text-danger-600">{{ $academicPerformance['failed_courses'] }} failed</p></div>
        <div class="card p-6">
            <h3 class="font-semibold text-secondary-800 mb-4">Grade Distribution</h3>
            <div class="h-48"><canvas id="gradeChart"></canvas></div>
        </div>
    </div>
    <div class="card p-6 mb-6"><h3 class="font-semibold text-secondary-800 mb-4">Credit Summary</h3><p class="text-sm text-secondary-600">{{ $academicPerformance['total_credits_attempted'] }} attempted · {{ $academicPerformance['total_credits_earned'] }} earned</p>@if($academicPerformance['previous_gpa'] !== null)<p class="text-sm text-secondary-600 mt-1">Previous semester GPA: {{ number_format($academicPerformance['previous_gpa'], 2) }}</p>@endif</div>
    <div class="card p-6">
        <h3 class="font-semibold text-secondary-800 mb-4">Semester GPA Trend</h3>
        <div class="h-64"><canvas id="gpaTrendChart"></canvas></div>
    </div>
    <div class="card p-6 mt-6"><h3 class="font-semibold text-secondary-800 mb-4">Published Performance</h3><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Course</th><th>Semester</th><th>Score</th><th>Grade</th><th>Credits</th></tr></thead><tbody>@forelse($academicPerformance['results'] as $result)<tr><td>{{ $result->course?->name }}</td><td>Sem {{ $result->semester }} {{ $result->academic_year }}</td><td>{{ $result->total_score ?? 'N/A' }}</td><td>{{ $result->grade ?? 'N/A' }}</td><td>{{ $result->credit_hours }}</td></tr>@empty<tr><td colspan="5" class="text-center py-8 text-secondary-400">No published results yet</td></tr>@endforelse</tbody></table></div></div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const gradeData = @json($gradeDistribution);
    window.initBarChart('gradeChart', Object.keys(gradeData), Object.values(gradeData), 'Grades');
    const gpaData = @json($semesterGPA);
    window.initLineChart('gpaTrendChart', gpaData.map(d => d.semester), gpaData.map(d => d.gpa), 'GPA');
});
</script>
@endpush
@endsection
