@extends('layouts.app')
@section('title', 'Results · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header"><div><p class="eyebrow">TEACHING · ASSESSMENT</p><h1 class="page-title">Results management</h1><p class="page-subtitle">Select an assigned course to enter and review student results.</p></div></div>
    <div class="card bg-surface-muted/60 p-5">
        <x-section-heading title="Course context" description="Load the class roster for an assigned course." />
        <form method="GET" class="flex flex-wrap items-center gap-4">
            <label for="course" class="sr-only">Course</label>
            <select id="course" name="course" class="form-input w-auto">
                <option value="">Select assigned course</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ $selectedCourse?->id === $course->id ? 'selected' : '' }}>{{ $course->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary btn-sm">Load class roster</button>
        </form>
    </div>
    @if($selectedCourse)
        <div class="card overflow-hidden">
            <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Enter results" :description="$selectedCourse->name . ' · ' . ($selectedCourse->code ?? 'Course context')" /></div>
            @if($enrolledStudents->isEmpty())
                <x-campus-empty-state title="No enrolled students" description="There are no students currently enrolled in this course." icon="users" />
            @else
                @foreach($enrolledStudents as $student)
                    @php($result = $existingResults->get($student->id))
                    <form method="POST" action="{{ route('lecturer.results.store') }}" class="border-b border-border px-5 py-5 last:border-0">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">
                        <input type="hidden" name="semester" value="{{ $student->semester }}">
                        <input type="hidden" name="academic_year" value="{{ now()->year . '-' . (now()->year + 1) }}">
                        <div class="grid items-end gap-3 md:grid-cols-7">
                            <div class="md:col-span-2"><p class="text-sm font-semibold text-text-primary">{{ $student->user->name }}</p><p class="mt-1 text-xs text-text-muted">{{ $student->student_id }}</p></div>
                            @foreach(['assignment_score' => 'CA', 'midterm_score' => 'Midterm', 'final_score' => 'Exam', 'practical_score' => 'Practical'] as $field => $label)
                                <div><label class="text-xs text-secondary-500" for="{{ $field }}_{{ $student->id }}">{{ $label }}</label><input id="{{ $field }}_{{ $student->id }}" type="number" name="{{ $field }}" min="0" max="100" step="0.01" value="{{ $result?->$field }}" class="form-input"></div>
                            @endforeach
                            <div><label class="text-xs text-secondary-500" for="credit_hours_{{ $student->id }}">Credits</label><input id="credit_hours_{{ $student->id }}" type="number" name="credit_hours" min="1" max="20" value="{{ $result?->credit_hours ?? $selectedCourse->credits }}" class="form-input"></div>
                            <button type="submit" class="btn-primary btn-sm">Save Result</button>
                        </div>
                    </form>
                @endforeach
            @endif
        </div>
    @endif
    <div class="card overflow-hidden">
        <div class="border-b border-border bg-surface-muted/60 p-5"><x-section-heading title="Submitted results" description="Existing result records and publication status." /></div><div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Course</th><th>Score</th><th>Grade</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($results as $result)
                        <tr>
                            <td class="text-sm">{{ $result->student->user->name }}</td>
                            <td class="text-sm">{{ $result->course->name }}</td>
                            <td class="text-sm">{{ $result->total_score ?? 'N/A' }}</td>
                            <td><span class="badge-{{ $result->getGradeColor() }}">{{ $result->grade ?? 'N/A' }}</span></td>
                            <td><span class="badge-{{ $result->status == 'published' ? 'success' : 'warning' }} text-[10px]">{{ ucfirst($result->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0"><x-campus-empty-state title="No results found" description="Saved results will appear here once they are entered." icon="book" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $results->links() }}</div>
    </div>
</div>
@endsection
