@extends('layouts.app')
@section('title', 'Courses · ' . institution_name())
@php($filtered = collect(request()->only(['department', 'status']))->filter()->isNotEmpty())
@section('content')
<x-page-header eyebrow="Academic catalogue" title="Courses" :subtitle="$courses->total() . ' ' . \Illuminate\Support\Str::plural('course', $courses->total()) . ($filtered ? ' match these filters.' : ' in the catalogue. Open a course to set prerequisites, its programme, or archive it.')">
    <a href="{{ route('universityadmin.courses.allocation') }}" class="btn-secondary"><x-icon name="user-round" class="h-4 w-4" /> Allocate lecturers</a>
    <a href="#new-course" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New course</a>
</x-page-header>

<form method="GET" class="mb-6 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end" role="search" aria-label="Filter courses">
    <div><label for="f-dept" class="form-label">Department</label><select id="f-dept" name="department" class="form-input"><option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
    <div><label for="f-status" class="form-label">Status</label><select id="f-status" name="status" class="form-input"><option value="">Any status</option>@foreach(['active', 'inactive', 'upcoming', 'completed'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
    <div class="flex gap-2"><button class="btn-secondary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if($filtered)<a href="{{ route('universityadmin.courses') }}" class="btn-ghost">Clear</a>@endif</div>
</form>

@if($courses->isEmpty())
    <x-empty :title="$filtered ? 'No courses match these filters' : 'No courses yet'" icon="book-open">{{ $filtered ? 'Clear the filters to see every course.' : 'Create the first course below.' }}</x-empty>
@else
    <div class="table-wrap">
        <table class="data-table">
            <caption class="sr-only">Courses</caption>
            <thead><tr><th scope="col">Course</th><th scope="col">Department</th><th scope="col">Level · Sem.</th><th scope="col">Lecturer</th><th scope="col" class="num">Units</th><th scope="col" class="num">Registered</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach($courses as $course)
                    <tr>
                        <td><a href="{{ route('universityadmin.courses.show', $course) }}" class="font-medium text-ink hover:underline">{{ $course->code }}</a><span class="block max-w-xs truncate text-xs text-ink-muted">{{ $course->name }}</span></td>
                        <td>{{ $course->department?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap">{{ $course->year }}00 · {{ $course->semester }}</td>
                        <td>@if($course->lecturer?->user){{ $course->lecturer->user->name }}@else<span class="badge-warning">Unassigned</span>@endif</td>
                        <td class="num">{{ $course->credits }}</td>
                        <td class="num">{{ $course->getEnrolledStudentsCount() }}</td>
                        <td>@if($course->archived_at)<span class="badge-secondary">Archived</span>@else<x-status-badge :status="$course->status" />@endif</td>
                        <td class="whitespace-nowrap text-right"><a class="btn-ghost btn-sm" href="{{ route('universityadmin.courses.edit', $course) }}">Edit<span class="sr-only"> {{ $course->code }}</span></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $courses->links() }}</div>
@endif

<section id="new-course" class="fieldset mt-8" aria-labelledby="nc-h">
    <h2 id="nc-h" class="fieldset-legend">New course</h2>
    <form method="POST" action="{{ route('universityadmin.courses.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @csrf
        @include('admin.courses._fields', ['programmes' => $programmes ?? collect()])
        <div class="sm:col-span-2 lg:col-span-3"><button class="btn-primary" type="submit">Create course</button></div>
    </form>
</section>
@endsection
