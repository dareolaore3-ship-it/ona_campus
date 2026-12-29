@extends('layouts.app')
@section('title', 'Departments · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div><p class="eyebrow">ACADEMIC STRUCTURE</p><h1 class="page-title">Departments</h1><p class="page-subtitle">Review the departments and academic activity across the university.</p></div>
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Department directory" description="Student, lecturer, and course counts are supplied by the university records." /></div><div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Code</th><th>Students</th><th>Lecturers</th><th>Courses</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($departments as $dept)
                        <tr>
                            <td class="text-sm font-medium text-secondary-800">{{ $dept->name }}</td>
                            <td class="text-sm">{{ $dept->code ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $dept->students_count }}</td>
                            <td class="text-sm">{{ $dept->lecturers_count }}</td>
                            <td class="text-sm">{{ $dept->courses_count }}</td>
                            <td><span class="badge-{{ $dept->is_active ? 'success' : 'secondary' }}">{{ $dept->is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-0"><x-campus-empty-state title="No departments found" description="Department records will appear here when they are available." icon="book" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
