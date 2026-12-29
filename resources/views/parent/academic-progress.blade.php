@extends('layouts.app')
@section('title', 'Academic Progress · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Academic Progress</h1><p class="page-subtitle">Track your child's academic journey</p></div>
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
    @if($student && $academicPerformance)
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6"><div class="stat-card"><p class="text-sm text-secondary-500">Current GPA</p><p class="text-2xl font-bold mt-1">{{ $academicPerformance['current_gpa'] ?? 'N/A' }}</p></div><div class="stat-card"><p class="text-sm text-secondary-500">CGPA</p><p class="text-2xl font-bold mt-1">{{ $academicPerformance['cgpa'] ?? 'N/A' }}</p></div><div class="stat-card"><p class="text-sm text-secondary-500">Academic Status</p><p class="text-lg font-bold mt-2">{{ $academicPerformance['academic_status'] }}</p></div><div class="stat-card"><p class="text-sm text-secondary-500">Previous GPA</p><p class="text-2xl font-bold mt-1">{{ $academicPerformance['previous_gpa'] ?? 'N/A' }}</p></div></div>
    <div class="card p-6 mb-6"><div class="grid grid-cols-2 md:grid-cols-5 gap-4"><div><p class="text-sm text-secondary-500">Passed Courses</p><p class="text-xl font-bold">{{ $academicPerformance['passed_courses'] }}</p></div><div><p class="text-sm text-secondary-500">Failed Courses</p><p class="text-xl font-bold">{{ $academicPerformance['failed_courses'] }}</p></div><div><p class="text-sm text-secondary-500">Credits Attempted</p><p class="text-xl font-bold">{{ $academicPerformance['total_credits_attempted'] }}</p></div><div><p class="text-sm text-secondary-500">Credits Earned</p><p class="text-xl font-bold">{{ $academicPerformance['total_credits_earned'] }}</p></div><div><p class="text-sm text-secondary-500">Published Results</p><p class="text-xl font-bold">{{ $academicPerformance['results']->count() }}</p></div></div></div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card p-6">
            <h3 class="font-semibold mb-4">GPA Trend</h3>
            <div class="h-48"><canvas id="parentGpaChart"></canvas></div>
        </div>
        <div class="card p-6">
            <h3 class="font-semibold mb-4">Grade Distribution</h3>
            <div class="h-48"><canvas id="parentGradeChart"></canvas></div>
        </div>
    </div>
    @push('scripts')
    <script>
        const gpaData = @json($academicPerformance['semester_gpa']);
        window.initLineChart('parentGpaChart', gpaData.map(d => d.semester), gpaData.map(d => d.gpa), 'GPA');
        const gradeData = @json($academicPerformance['grade_distribution']);
        window.initBarChart('parentGradeChart', Object.keys(gradeData), Object.values(gradeData), 'Grades');
    </script>
    @endpush
    @else
    <div class="card p-8 text-center text-secondary-400">Select a child to view academic progress</div>
    @endif
</div>
@endsection
