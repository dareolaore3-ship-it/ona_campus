@extends('layouts.app')
@section('title', 'Results · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header"><div><p class="eyebrow">ACADEMIC RECORD</p><h1 class="page-title">Published results</h1><p class="page-subtitle">Review the results released to your academic record.</p></div></div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="stat-card"><p class="text-sm text-secondary-500">Current GPA</p><p class="mt-1 text-2xl font-bold text-primary-700">{{ $performance['current_gpa'] !== null ? number_format($performance['current_gpa'], 2) : 'N/A' }}</p><p class="mt-1 text-xs text-secondary-500">Current academic period</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">CGPA</p><p class="mt-1 text-2xl font-bold text-primary-700">{{ $performance['cgpa'] !== null ? number_format($performance['cgpa'], 2) : 'N/A' }}</p><p class="mt-1 text-xs text-secondary-500">Published history</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Credits earned</p><p class="mt-1 text-2xl font-bold text-text-primary">{{ $performance['total_credits_earned'] }}</p><p class="mt-1 text-xs text-secondary-500">Of {{ $performance['total_credits_attempted'] }} attempted</p></div>
        <div class="stat-card"><p class="text-sm text-secondary-500">Academic standing</p><p class="mt-1 text-lg font-bold text-text-primary">{{ $performance['academic_status'] }}</p><p class="mt-1 text-xs text-secondary-500">Based on published results</p></div>
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Course results" description="Published scores and grades from your academic record." /></div><div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Course</th><th>Semester</th><th>Credits</th><th>Score</th><th>Grade</th><th>Grade point</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($results as $result)
                        <tr>
                            <td class="text-sm font-medium text-secondary-800"><span class="block">{{ $result->course->name }}</span><span class="text-xs font-normal text-secondary-500">{{ $result->course->code }}</span></td>
                            <td class="text-sm">Sem {{ $result->semester }} {{ $result->academic_year }}</td>
                            <td class="text-sm">{{ $result->credit_hours ?? $result->course->credits ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $result->total_score ?? 'N/A' }}</td>
                            <td><span class="badge-{{ $result->getGradeColor() }}">{{ $result->grade ?? 'N/A' }}</span></td>
                            <td class="text-sm">{{ $result->grade_points ?? 'N/A' }}</td>
                            <td><span class="badge-success text-[10px]">{{ ucfirst($result->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-0"><x-campus-empty-state title="No results published yet" description="Published course results will appear here when they are released." icon="book" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $results->links() }}</div>
    </div>
</div>
@endsection
