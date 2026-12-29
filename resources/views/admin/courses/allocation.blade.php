@extends('layouts.app')
@section('title', 'Course allocation · ' . institution_name())
@php($breadcrumbs = ['Courses' => route('universityadmin.courses'), 'Allocation' => null])
@section('content')
<x-page-header eyebrow="Academic catalogue" title="Lecturer allocation" subtitle="Only the allocated lecturer can take attendance and enter scores for a course. Unassigned courses are listed first." />
@php($sorted = $courses->getCollection()->sortBy(fn ($c) => ($c->lecturer_id ? '1' : '0') . $c->code))
@if($sorted->isEmpty())
    <x-empty title="No courses to allocate" icon="book-open">Create courses first.</x-empty>
@else
    <ul class="card divide-y divide-line" role="list">
        @foreach($sorted as $course)
            <li class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0"><p class="font-semibold text-ink">{{ $course->code }} <span class="font-normal text-ink-soft">{{ $course->name }}</span></p><p class="text-xs text-ink-muted">{{ $course->department?->name }} · {{ $course->year }}00 · S{{ $course->semester }} · {{ $course->enrollments->where('status', 'enrolled')->count() }} registered</p></div>
                <form method="POST" action="{{ route('universityadmin.courses.assign-lecturer', $course) }}" class="flex w-full gap-2 lg:w-auto">@csrf
                    <label class="sr-only" for="lec-{{ $course->id }}">Lecturer for {{ $course->code }}</label>
                    <select id="lec-{{ $course->id }}" name="lecturer_id" class="form-input lg:w-72"><option value="">Unassigned</option>@foreach($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected($course->lecturer_id === $lecturer->id)>{{ $lecturer->user?->name }} · {{ $lecturer->employee_id }}</option>@endforeach</select>
                    <button class="btn-secondary shrink-0" type="submit">Save</button>
                </form>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $courses->links() }}</div>
@endif
@endsection
