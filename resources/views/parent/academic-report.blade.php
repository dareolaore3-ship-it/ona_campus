@extends('layouts.app')
@section('title', 'Academic report · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="My children" title="Academic report" subtitle="A printable semester report: registration, published results, GPA and fees for one child.">
        @if($report)<button type="button" onclick="window.print()" class="btn-secondary print:hidden"><x-icon name="printer" class="h-4 w-4" /> Print</button>@endif
    </x-page-header>

    <form method="GET" class="grid gap-3 print:hidden sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_.8fr_auto] lg:items-end" aria-label="Choose report">
        <div><label for="r-child" class="form-label">Child</label><select id="r-child" name="student_id" class="form-input" required><option value="">Choose a child…</option>@foreach($children as $child)<option value="{{ $child->id }}" @selected(request('student_id') == $child->id)>{{ $child->user?->name }} · {{ $child->student_id }}</option>@endforeach</select></div>
        <div><label for="r-year" class="form-label">Session</label><input id="r-year" name="academic_year" class="form-input" placeholder="2026-2027" value="{{ request('academic_year') }}" required></div>
        <div><label for="r-sem" class="form-label">Semester</label><select id="r-sem" name="semester" class="form-input" required><option value="">Choose…</option>@foreach(['1' => 'First', '2' => 'Second', '3' => 'Third'] as $v => $l)<option value="{{ $v }}" @selected(request('semester') === $v)>{{ $l }}</option>@endforeach</select></div>
        <button class="btn-primary" type="submit">Show report</button>
    </form>

    @if(! $report)
        <x-empty title="Choose a child, session and semester" icon="file-text" class="print:hidden" />
    @else
        @php
            $statusTone = match($report['payment']['status']) { 'Cleared' => 'success', 'Outstanding', 'Pending' => 'warning', default => 'secondary' };
            $currency = $report['institution']['currency'] ?? 'NGN';
        @endphp
        @if(session('report_download_url'))
            <div class="alert-info print:hidden" role="status"><x-icon name="download" class="h-5 w-5 shrink-0" /><span>The report is ready to download as a PDF. <a href="{{ session('report_download_url') }}" class="link font-medium">Download the PDF</a></span></div>
        @endif
        <div class="flex flex-wrap gap-2 print:hidden">
            <form method="POST" action="{{ route('parent.academic-report.send') }}">@csrf<input type="hidden" name="student_id" value="{{ request('student_id') }}"><input type="hidden" name="academic_year" value="{{ request('academic_year') }}"><input type="hidden" name="semester" value="{{ request('semester') }}"><button class="btn-secondary" type="submit"><x-icon name="mail" class="h-4 w-4" /> Email me this report</button></form>
            <a href="{{ route('parent.academic-report.pdf', request()->only(['student_id', 'academic_year', 'semester'])) }}" class="btn-ghost"><x-icon name="download" class="h-4 w-4" /> Download PDF</a>
        </div>

        <article class="card overflow-hidden print:border-0">
            <header class="border-b-4 border-navy-900 px-6 py-6 sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-primary-700">{{ $report['institution']['code'] ?? brand_name() }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ $report['institution']['name'] ?? brand_name() }}</p>
                <h2 class="mt-4 font-display text-2xl font-semibold text-ink">Academic Report</h2>
            </header>

            <section class="border-b border-line px-6 py-6 sm:px-8" aria-labelledby="ar-student">
                <h3 id="ar-student" class="mb-4 text-xs font-semibold uppercase tracking-[0.12em] text-ink-muted">Student</h3>
                <dl class="grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                    @foreach(['Name' => $report['student']['name'], 'Student number' => $report['student']['student_id'], 'Department' => $report['student']['department'] ?? '—', 'Level' => $report['student']['year'] ?? '—', 'Session' => $report['academic_period']['academic_year'], 'Semester' => $report['academic_period']['semester'], 'Parent or guardian' => $report['parent']['name']] as $k => $v)
                        <div class="flex justify-between gap-4 border-b border-line pb-2"><dt class="text-ink-muted">{{ $k }}</dt><dd class="text-right font-medium text-ink">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section class="border-b border-line px-6 py-6 sm:px-8" aria-labelledby="ar-reg">
                <h3 id="ar-reg" class="mb-4 text-xs font-semibold uppercase tracking-[0.12em] text-ink-muted">Course registration · {{ $report['registration']['status'] }}</h3>
                <div class="overflow-x-auto"><table class="data-table"><thead><tr><th scope="col">#</th><th scope="col">Code</th><th scope="col">Title</th><th scope="col" class="num">Units</th><th scope="col">Status</th></tr></thead><tbody>
                    @forelse($report['registration']['courses'] as $i => $course)<tr><td class="text-ink-muted">{{ $i + 1 }}</td><td class="font-mono text-xs">{{ $course['code'] }}</td><td class="text-ink">{{ $course['name'] }}</td><td class="num">{{ $course['credit_units'] }}</td><td>{{ ucfirst($course['status']) }}</td></tr>@empty<tr><td colspan="5" class="text-ink-muted">No courses registered.</td></tr>@endforelse
                </tbody></table></div>
                <p class="mt-3 text-sm text-ink-soft">Total registered units: <strong class="text-ink">{{ $report['registration']['total_registered_credits'] }}</strong></p>
            </section>

            <section class="border-b border-line px-6 py-6 sm:px-8" aria-labelledby="ar-res">
                <h3 id="ar-res" class="mb-4 text-xs font-semibold uppercase tracking-[0.12em] text-ink-muted">Published results</h3>
                <div class="overflow-x-auto"><table class="data-table"><thead><tr><th scope="col">#</th><th scope="col">Code</th><th scope="col">Title</th><th scope="col" class="num">Units</th><th scope="col" class="num">Score</th><th scope="col">Grade</th><th scope="col" class="num">Point</th></tr></thead><tbody>
                    @forelse($report['results'] as $i => $result)<tr><td class="text-ink-muted">{{ $i + 1 }}</td><td class="font-mono text-xs">{{ $result['code'] }}</td><td class="text-ink">{{ $result['name'] }}</td><td class="num">{{ $result['credit_units'] }}</td><td class="num">{{ $result['score'] ?? '—' }}</td><td class="font-semibold text-ink">{{ $result['grade'] ?? '—' }}</td><td class="num">{{ $result['grade_point'] ?? '—' }}</td></tr>@empty<tr><td colspan="7" class="text-ink-muted">No published results for this semester.</td></tr>@endforelse
                </tbody></table></div>
            </section>

            <section class="border-b border-line px-6 py-6 sm:px-8" aria-labelledby="ar-perf">
                <h3 id="ar-perf" class="mb-4 text-xs font-semibold uppercase tracking-[0.12em] text-ink-muted">Performance</h3>
                <dl class="grid grid-cols-2 gap-5 sm:grid-cols-3">
                    @foreach(['Semester GPA' => $report['performance']['semester_gpa'] ?? '—', 'CGPA' => $report['performance']['cgpa'] ?? '—', 'Units attempted' => $report['performance']['attempted_credits'], 'Units earned' => $report['performance']['earned_credits'], 'Courses passed' => $report['performance']['passed_courses'], 'Courses failed' => $report['performance']['failed_courses']] as $k => $v)
                        <div class="metric"><dt class="metric-label">{{ $k }}</dt><dd class="metric-value !text-xl">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section class="px-6 py-6 sm:px-8" aria-labelledby="ar-fees">
                <h3 id="ar-fees" class="mb-4 flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.12em] text-ink-muted">Recorded fees <span class="badge-{{ $statusTone }} normal-case tracking-normal">{{ $report['payment']['status'] }}</span></h3>
                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div class="metric"><dt class="metric-label">Amount due</dt><dd class="metric-value !text-xl">{{ money_exact($report['payment']['total_amount_due'], $currency) }}</dd></div>
                    <div class="metric"><dt class="metric-label">Amount paid</dt><dd class="metric-value !text-xl">{{ money_exact($report['payment']['total_amount_paid'], $currency) }}</dd></div>
                    <div class="metric"><dt class="metric-label">Outstanding</dt><dd class="metric-value !text-xl">{{ money_exact($report['payment']['outstanding_balance'], $currency) }}</dd></div>
                </dl>
            </section>
            <footer class="border-t border-line px-6 py-4 text-xs text-ink-muted sm:px-8">{{ $report['summary']['registered_courses'] }} registered courses · {{ $report['summary']['published_results'] }} published results · generated {{ now()->format('j M Y') }} with {{ brand_name() }}</footer>
        </article>
    @endif
</div>
@endsection
