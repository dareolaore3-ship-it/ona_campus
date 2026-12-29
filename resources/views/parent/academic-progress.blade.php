@extends('layouts.app')
@section('title', 'Academic progress · ' . institution_name())
@php
    $fmt = fn ($v) => $v !== null ? number_format((float) $v, 2) : '—';
    $maxPoint = $student ? (float) (app(\App\Services\Academic\GradingService::class)->defaultScale($student->university_id)?->max_point ?? 4) : 4;
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="My children" title="Academic progress" subtitle="GPA and grades from published results only." />

    @if($children->isEmpty())
        <x-empty title="Select a child to view academic progress" icon="users">No approved children are linked to this account yet. <a href="{{ route('parent.connect-child') }}" class="link">Connect a child</a> to follow their progress.</x-empty>
    @else
        <form method="GET" class="flex flex-wrap items-end gap-3" aria-label="Choose child">
            <div class="min-w-[16rem]"><label for="student_id" class="form-label">Child</label><select id="student_id" name="student_id" class="form-input" onchange="this.form.submit()"><option value="">Choose a child…</option>@foreach($children as $child)<option value="{{ $child->id }}" @selected(request('student_id') == $child->id)>{{ $child->user?->name }} · {{ $child->student_id }}</option>@endforeach</select></div>
            <noscript><button class="btn-secondary">Show</button></noscript>
        </form>

        @if($student && $academicPerformance)
            @php($p = $academicPerformance)
            <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <x-stat label="CGPA" :value="$fmt($p['cgpa'])" icon="trending-up" :hint="$p['academic_status']" />
                <x-stat label="This semester GPA" :value="$fmt($p['current_gpa'])" icon="calendar-check" :hint="'Last semester ' . $fmt($p['previous_gpa'])" />
                <x-stat label="Units earned" :value="number_format($p['total_credits_earned'])" icon="award" :hint="'of ' . number_format($p['total_credits_attempted']) . ' attempted'" />
                <x-stat label="Courses passed" :value="number_format($p['passed_courses'])" icon="circle-check" :hint="number_format($p['failed_courses']) . ' failed'" />
            </section>
            <div class="grid gap-6 lg:grid-cols-2">
                <section class="card" aria-labelledby="t-h"><div class="card-header"><h2 id="t-h" class="card-title">GPA by semester</h2></div><div class="card-body">
                    @if(empty($p['semester_gpa']))<p class="text-sm text-ink-muted">No published semesters yet.</p>@else
                    <ul class="space-y-3" role="list">@foreach($p['semester_gpa'] as $row)<li class="grid grid-cols-[minmax(7rem,9rem)_1fr_3rem] items-center gap-3 text-sm"><span class="text-ink-muted">{{ $row['semester'] }}</span><span class="progress-track !h-2.5" role="presentation"><span class="progress-value block" style="width: {{ $row['gpa'] !== null ? min(100, round($row['gpa'] / $maxPoint * 100)) : 0 }}%"></span></span><span class="text-right font-semibold tabular-nums text-ink">{{ $fmt($row['gpa']) }}</span></li>@endforeach</ul>@endif
                </div></section>
                <section class="card" aria-labelledby="g-h"><div class="card-header"><h2 id="g-h" class="card-title">Grades</h2></div><div class="card-body">
                    @php($dist = collect($p['grade_distribution'])->filter(fn ($c, $g) => filled($g))->sortKeys())
                    @if($dist->isEmpty())<p class="text-sm text-ink-muted">No graded courses yet.</p>@else
                    <ul class="space-y-2.5" role="list">@foreach($dist as $grade => $count)<li class="grid grid-cols-[2rem_1fr_2rem] items-center gap-3 text-sm"><span class="font-semibold text-ink">{{ $grade }}</span><span class="progress-track !h-2" role="presentation"><span class="progress-value block !bg-navy-700" style="width: {{ round($count / max(1, $dist->max()) * 100) }}%"></span></span><span class="text-right tabular-nums">{{ $count }}</span></li>@endforeach</ul>@endif
                </div></section>
            </div>
        @else
            <x-empty title="Select a child to view academic progress" icon="trending-up" />
        @endif
    @endif
</div>
@endsection
