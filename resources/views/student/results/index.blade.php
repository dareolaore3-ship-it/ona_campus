@extends('layouts.app')
@section('title', 'Results · ' . institution_name())
@php
    $p = $performance;
    $filtered = collect(request()->only(['semester', 'academic_year']))->filter()->isNotEmpty();
    $fmt = fn ($v) => $v !== null ? number_format((float) $v, 2) : '—';
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Learning" title="Results" subtitle="Only results your institution has published appear here. Scores still being entered or reviewed are not shown.">
        <a href="{{ route('student.transcript') }}" class="btn-secondary"><x-icon name="file-text" class="h-4 w-4" /> Transcript</a>
        <a href="{{ route('student.gpa-analytics') }}" class="btn-ghost">GPA trend</a>
    </x-page-header>

    <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="CGPA" :value="$fmt($p['cgpa'])" icon="trending-up" :hint="$p['academic_status']" />
        <x-stat label="This semester GPA" :value="$fmt($p['current_gpa'])" icon="calendar-check" :hint="$p['previous_gpa'] !== null ? 'Last semester ' . $fmt($p['previous_gpa']) : 'No earlier semester'" />
        <x-stat label="Credits earned" :value="number_format($p['total_credits_earned'])" icon="award" :hint="'of ' . number_format($p['total_credits_attempted']) . ' attempted'" />
        <x-stat label="Courses failed" :value="number_format($p['failed_courses'])" icon="circle-alert" tone="accent" :hint="number_format($p['passed_courses']) . ' passed'" />
    </section>

    <form method="GET" class="flex flex-wrap items-end gap-3" aria-label="Filter results">
        <div><label for="academic_year" class="form-label">Session</label><input id="academic_year" name="academic_year" value="{{ request('academic_year') }}" class="form-input w-40" placeholder="2026-2027" pattern="\d{4}-\d{4}"></div>
        <div><label for="semester" class="form-label">Semester</label><select id="semester" name="semester" class="form-input w-36"><option value="">All</option>@foreach(['1' => 'First', '2' => 'Second', '3' => 'Third'] as $v => $l)<option value="{{ $v }}" @selected(request('semester') == $v)>{{ $l }}</option>@endforeach</select></div>
        <button class="btn-secondary" type="submit">Show</button>@if($filtered)<a href="{{ route('student.results') }}" class="btn-ghost">All results</a>@endif
    </form>

    @if($results->isEmpty())
        <x-empty :title="$filtered ? 'No published results for this selection' : 'No results published yet'" icon="notebook-pen">Results appear here as soon as your institution releases them. You will also get a notification.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Published results</caption>
                <thead><tr><th scope="col">Course</th><th scope="col" class="hidden sm:table-cell">Session</th><th scope="col" class="num">Units</th><th scope="col" class="num">Score</th><th scope="col">Grade</th><th scope="col" class="num">Points</th></tr></thead>
                <tbody>
                    @foreach($results as $result)
                        <tr>
                            <td class="min-w-[10rem]"><span class="font-mono text-xs text-ink-muted">{{ $result->course?->code }}</span><span class="block font-medium text-ink">{{ $result->course?->name }}</span><span class="block text-xs text-ink-muted sm:hidden">{{ ['1' => 'First', '2' => 'Second', '3' => 'Third'][(string) $result->semester] ?? $result->semester }} · {{ $result->academic_year }}</span></td>
                            <td class="hidden whitespace-nowrap sm:table-cell">{{ ['1' => 'First', '2' => 'Second', '3' => 'Third'][(string) $result->semester] ?? $result->semester }} · {{ $result->academic_year }}</td>
                            <td class="num">{{ $result->credit_hours ?? $result->course?->credits ?? '—' }}</td>
                            <td class="num">{{ $result->total_score !== null ? rtrim(rtrim(number_format((float) $result->total_score, 1), '0'), '.') : '—' }}</td>
                            <td><span class="badge-{{ $result->getGradeColor() }} min-w-8 justify-center">{{ $result->grade ?? '—' }}</span></td>
                            <td class="num">{{ $result->grade_points !== null ? number_format((float) $result->grade_points, 1) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $results->links() }}
    @endif
</div>
@endsection
