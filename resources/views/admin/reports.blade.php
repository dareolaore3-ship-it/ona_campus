@extends('layouts.app')
@section('title', 'Platform reports · ' . brand_name())
@php
    $max = max(1, (int) collect($monthlyRegistrations)->max('count'));
    $totals = ['students' => $universityStats->sum('students_count'), 'lecturers' => $universityStats->sum('lecturers_count'), 'departments' => $universityStats->sum('departments_count'), 'courses' => $universityStats->sum('courses_count')];
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Platform" title="Reports" :subtitle="'Size of every institution on ' . brand_name() . ' and new accounts over the last twelve months.'" />

    <section aria-label="Platform totals" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Institutions" :value="number_format($universityStats->count())" icon="building-2" />
        <x-stat label="Students" :value="number_format($totals['students'])" icon="graduation-cap" />
        <x-stat label="Lecturers" :value="number_format($totals['lecturers'])" icon="users" />
        <x-stat label="Courses" :value="number_format($totals['courses'])" icon="book-open" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.3fr_1fr] [&>*]:min-w-0">
        <section aria-labelledby="inst-h">
            <h2 id="inst-h" class="section-title mb-3">By institution</h2>
            @if($universityStats->isEmpty())
                <x-empty title="No institutions yet" icon="building-2" />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Institution</th><th scope="col" class="num">Students</th><th scope="col" class="num">Lecturers</th><th scope="col" class="num">Departments</th><th scope="col" class="num">Courses</th></tr></thead>
                        <tbody>
                            @foreach($universityStats->sortByDesc('students_count') as $stat)
                                <tr><td class="font-medium text-ink">{{ $stat->name }}</td><td class="num">{{ number_format($stat->students_count) }}</td><td class="num">{{ number_format($stat->lecturers_count) }}</td><td class="num">{{ number_format($stat->departments_count) }}</td><td class="num">{{ number_format($stat->courses_count) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card" aria-labelledby="reg-h">
            <div class="card-header"><h2 id="reg-h" class="card-title">New accounts per month</h2><span class="text-xs text-ink-muted">{{ number_format(collect($monthlyRegistrations)->sum('count')) }} in 12 months</span></div>
            <div class="card-body">
                @if(collect($monthlyRegistrations)->isEmpty())
                    <p class="text-sm text-ink-muted">No accounts were created in the last twelve months.</p>
                @else
                    <ul class="space-y-2.5" role="list">
                        @foreach($monthlyRegistrations as $row)
                            <li class="grid grid-cols-[4.5rem_1fr_3rem] items-center gap-3 text-sm">
                                <span class="text-ink-muted">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $row->month)->format('M Y') }}</span>
                                <span class="progress-track !h-2" role="presentation"><span class="progress-value block" style="width: {{ round($row->count / $max * 100) }}%"></span></span>
                                <span class="text-right font-medium tabular-nums text-ink">{{ number_format($row->count) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
