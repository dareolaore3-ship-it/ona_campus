@extends('layouts.app')
@section('title', 'Coursework · ' . institution_name())
@section('content')
<x-page-header eyebrow="Learning" title="Coursework" subtitle="Materials and assignments from the courses you are registered on." />
<section class="mb-8" aria-labelledby="due-title">
    <h2 id="due-title" class="section-title mb-3">Assignments</h2>
    @if($assignments->isEmpty())
        <x-empty title="No assignments yet" icon="clipboard-list" />
    @else
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Assignment</th><th>Course</th><th>Due</th><th>Status</th></tr></thead>
            <tbody>@foreach($assignments as $a)
                @php($s = $mine->get($a->id))
                <tr><td><a class="font-medium text-ink hover:text-primary-700" href="{{ route('student.coursework', $a->course_id) }}#a-{{ $a->id }}">{{ $a->title }}</a></td><td>{{ $a->course?->code }}</td><td class="whitespace-nowrap">{{ $a->due_at->format('D j M, H:i') }}</td>
                <td>@if($s?->graded_at)<span class="badge-success">{{ rtrim(rtrim(number_format((float) $s->score, 2), '0'), '.') }}/{{ $a->max_score }}</span>@elseif($s)<span class="badge-info">Submitted</span>@elseif($a->due_at->isPast())<span class="badge-danger">Missed</span>@else<span class="badge-warning">To do</span>@endif</td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
</section>
<section aria-labelledby="c-title">
    <h2 id="c-title" class="section-title mb-3">Courses</h2>
    @if($courses->isEmpty())
        <x-empty title="You are not registered on any course yet" icon="book-open"><a class="link" href="{{ route('student.courses') }}">Register for courses</a></x-empty>
    @else
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach($courses as $c)
            <a href="{{ route('student.coursework', $c) }}" class="card card-hover p-4"><p class="text-xs font-semibold text-primary-700">{{ $c->code }}</p><p class="mt-1 font-medium text-ink">{{ $c->name }}</p><p class="mt-2 text-xs text-ink-muted">{{ $c->materials_count }} {{ \Illuminate\Support\Str::plural('material', $c->materials_count) }}</p></a>
        @endforeach</div>
    @endif
</section>
@endsection
