@extends('layouts.app')
@section('title', 'GPA trend · ' . institution_name())
@php
    $p = $academicPerformance;
    $maxPoint = (float) (app(\App\Services\Academic\GradingService::class)->defaultScale(auth()->user()->university_id)?->max_point ?? 4);
    $fmt = fn ($v) => $v !== null ? number_format((float) $v, 2) : '—';
    $dist = collect($gradeDistribution)->filter(fn ($c, $g) => $g !== '' && $g !== null)->sortKeys();
    $distMax = max(1, (int) $dist->max());
    $change = ($p['current_gpa'] !== null && $p['previous_gpa'] !== null) ? round($p['current_gpa'] - $p['previous_gpa'], 2) : null;
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Learning" title="GPA trend" :subtitle="'Worked out from your published results on a ' . rtrim(rtrim(number_format($maxPoint, 1), '0'), '.') . '-point scale.'">
        <a href="{{ route('student.results') }}" class="btn-secondary">All results</a>
    </x-page-header>

    <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="CGPA" :value="$fmt($p['cgpa'])" icon="trending-up" :hint="$p['academic_status']" />
        <x-stat label="This semester" :value="$fmt($currentGPA)" icon="calendar-check" :hint="$change !== null ? (($change >= 0 ? 'Up ' : 'Down ') . number_format(abs($change), 2) . ' on last semester') : 'No comparison yet'" />
        <x-stat label="Registered this semester" :value="number_format($p['registered_courses'])" icon="book-open" :hint="number_format($p['passed_courses']) . ' passed · ' . number_format($p['failed_courses']) . ' failed overall'" />
        <x-stat label="Credits earned" :value="number_format($p['total_credits_earned'])" icon="award" :hint="'of ' . number_format($p['total_credits_attempted']) . ' attempted'" />
    </section>

    <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section class="card" aria-labelledby="trend-h">
            <div class="card-header"><h2 id="trend-h" class="card-title">GPA by semester</h2></div>
            <div class="card-body">
                @if(empty($semesterGPA))
                    <p class="text-sm text-ink-muted">Your trend appears after your first results are published.</p>
                @else
                    <ul class="space-y-3" role="list">
                        @foreach($semesterGPA as $row)
                            <li class="grid grid-cols-[minmax(7rem,9rem)_1fr_3rem] items-center gap-3 text-sm">
                                <span class="text-ink-muted">{{ $row['semester'] }}</span>
                                <span class="progress-track !h-2.5" role="presentation"><span class="progress-value block" style="width: {{ $row['gpa'] !== null ? min(100, round($row['gpa'] / $maxPoint * 100)) : 0 }}%"></span></span>
                                <span class="text-right font-semibold tabular-nums text-ink">{{ $fmt($row['gpa']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
        <section class="card" aria-labelledby="dist-h">
            <div class="card-header"><h2 id="dist-h" class="card-title">Grades so far</h2></div>
            <div class="card-body">
                @if($dist->isEmpty())
                    <p class="text-sm text-ink-muted">No graded courses yet.</p>
                @else
                    <ul class="space-y-2.5" role="list">
                        @foreach($dist as $grade => $count)
                            <li class="grid grid-cols-[2rem_1fr_2rem] items-center gap-3 text-sm"><span class="font-semibold text-ink">{{ $grade }}</span><span class="progress-track !h-2" role="presentation"><span class="progress-value block !bg-navy-700" style="width: {{ round($count / $distMax * 100) }}%"></span></span><span class="text-right tabular-nums text-ink-soft">{{ $count }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>

    <section aria-labelledby="pub-h">
        <h2 id="pub-h" class="section-title mb-3">Published courses</h2>
        @if($p['results']->isEmpty())
            <x-empty title="No published results yet" icon="notebook-pen" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Course</th><th scope="col">Session</th><th scope="col" class="num">Units</th><th scope="col" class="num">Score</th><th scope="col">Grade</th></tr></thead>
                    <tbody>
                        @foreach($p['results']->sortByDesc(fn ($r) => $r->academic_year . $r->semester) as $result)
                            <tr><td><span class="font-mono text-xs text-ink-muted">{{ $result->course?->code }}</span> <span class="text-ink">{{ $result->course?->name }}</span></td><td class="whitespace-nowrap">Sem {{ $result->semester }} · {{ $result->academic_year }}</td><td class="num">{{ $result->credit_hours }}</td><td class="num">{{ $result->total_score ?? '—' }}</td><td><span class="badge-{{ $result->getGradeColor() }}">{{ $result->grade ?? '—' }}</span></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
