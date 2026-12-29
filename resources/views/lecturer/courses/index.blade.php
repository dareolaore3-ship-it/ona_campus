@extends('layouts.app')
@section('title', 'My courses · ' . institution_name())
@section('content')
<x-page-header eyebrow="Teaching" title="My courses" subtitle="Everything for a course in one place: students, registers, gradebook and coursework." />
@if($courses->isEmpty())
    <x-empty title="No courses have been assigned to you yet" icon="book-open">An administrator assigns courses under Course allocation.</x-empty>
@else
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($courses as $course)
            <article class="card flex flex-col">
                <div class="flex-1 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-xs font-semibold tracking-wide text-primary-700">{{ $course->code }}</p>
                        <span class="chip">{{ $course->credits }} units</span>
                    </div>
                    <h2 class="mt-1 font-display text-lg font-semibold leading-snug text-ink">{{ $course->name }}</h2>
                    <dl class="mt-3 grid grid-cols-3 gap-2 text-xs">
                        <div><dt class="text-ink-muted">Level</dt><dd class="font-medium text-ink">{{ $course->year }}</dd></div>
                        <div><dt class="text-ink-muted">Semester</dt><dd class="font-medium text-ink">{{ $course->semester }}</dd></div>
                        <div><dt class="text-ink-muted">Students</dt><dd class="font-medium text-ink">{{ $course->enrollments_count ?? 0 }}</dd></div>
                    </dl>
                    <p class="mt-3 text-xs text-ink-muted">{{ $course->department?->name }} · {{ $course->academic_year ?? 'Any session' }}</p>
                </div>
                <div class="grid grid-cols-2 gap-px border-t border-line bg-line text-sm sm:grid-cols-4">
                    <a href="{{ route('lecturer.courses.students', $course) }}" class="flex items-center justify-center gap-1.5 bg-white px-2 py-2.5 font-medium text-ink-soft hover:text-primary-700"><x-icon name="users" class="h-4 w-4" />Students</a>
                    <a href="{{ route('lecturer.registers') }}" class="flex items-center justify-center gap-1.5 bg-white px-2 py-2.5 font-medium text-ink-soft hover:text-primary-700"><x-icon name="clipboard-check" class="h-4 w-4" />Register</a>
                    <a href="{{ route('lecturer.gradebook', $course) }}" class="flex items-center justify-center gap-1.5 bg-white px-2 py-2.5 font-medium text-ink-soft hover:text-primary-700"><x-icon name="notebook-pen" class="h-4 w-4" />Grades</a>
                    <a href="{{ route('lecturer.coursework', $course) }}" class="flex items-center justify-center gap-1.5 bg-white px-2 py-2.5 font-medium text-ink-soft hover:text-primary-700"><x-icon name="folder-open" class="h-4 w-4" />Coursework</a>
                </div>
            </article>
        @endforeach
    </div>
    <div class="mt-6">{{ $courses->links() }}</div>
@endif
@endsection
