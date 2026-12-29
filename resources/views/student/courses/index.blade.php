@extends('layouts.app')
@section('title', 'My Courses · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">My Courses</h1><p class="page-subtitle">Manage your course enrollments</p></div>
    @if($availableCourses->count() > 0)
    <div class="card p-5 mb-6">
        <h3 class="font-semibold text-secondary-800 mb-3">Available Courses</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($availableCourses as $course)
                <div class="flex items-center justify-between p-3 rounded-lg bg-secondary-50">
                    <div>
                        <p class="text-sm font-medium text-secondary-800">{{ $course->name }}</p>
                        <p class="text-xs text-secondary-400">{{ $course->code }} &middot; {{ $course->credits }} credits</p>
                    </div>
                    <form method="POST" action="{{ route('student.courses.enroll') }}">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                        <button type="submit" class="btn-primary btn-sm">Enroll</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
    @endif
    <div class="card">
        <div class="px-6 py-4 border-b border-secondary-100"><h3 class="font-semibold">Enrolled Courses</h3></div>
        <div class="divide-y divide-secondary-100">
            @forelse($enrollments as $enrollment)
                <div class="px-6 py-4 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-secondary-800">{{ $enrollment->course->name }}</p>
                        <p class="text-xs text-secondary-400">{{ $enrollment->course->code }} &middot; {{ $enrollment->course->credits }} credits &middot; Semester {{ $enrollment->semester }} &middot; {{ $enrollment->academic_year }}</p>
                        <p class="text-xs text-success-600">Status: {{ ucfirst($enrollment->status) }}</p>
                    </div>
                    <form method="POST" action="{{ route('student.enrollments.drop', $enrollment) }}">
                        @csrf
                        <button type="submit" class="text-xs text-danger-600 hover:text-danger-700" onclick="return confirm('Drop this course?')">Drop</button>
                    </form>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-secondary-400">No enrolled courses</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
