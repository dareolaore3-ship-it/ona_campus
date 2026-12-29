@extends('layouts.app')
@section('title', 'Statement of result')
@php($breadcrumbs = ['Statement of result' => null])
@section('content')
<x-page-header eyebrow="Academic record" title="Statement of result" subtitle="Your published results by term, with GPA and cumulative GPA calculated from your institution's grading policy.">
    <a href="{{ route('student.transcript.pdf') }}" class="btn-primary"><x-icon name="download" class="h-4 w-4" /> Download PDF</a>
    <form method="POST" action="{{ route('student.transcript.email') }}">@csrf<button type="submit" class="btn-secondary"><x-icon name="mail" class="h-4 w-4" /> Email me this report</button></form>
</x-page-header>
@if(session('report_download_url'))
    <div class="alert-info mb-6" role="status"><x-icon name="download" class="h-5 w-5 shrink-0" /><span>Your statement is ready to download as a PDF. <a href="{{ session('report_download_url') }}" class="link font-medium">Download the PDF</a></span></div>
@endif
<div class="mb-8 grid gap-4 sm:grid-cols-3 motion-stagger">
    <x-stat label="CGPA" :value="$cgpa !== null ? number_format($cgpa, 2) : '—'" icon="award" :hint="$scale ? 'on a ' . number_format($scale->max_point, 1) . ' scale' : null" />
    <x-stat label="Standing" :value="$classification" icon="trending-up" />
    <x-stat label="Units passed" :value="$unitsPassed . ' of ' . $totalUnits" icon="book-marked" />
</div>
@forelse($terms as $t)
    <section class="card mb-5 overflow-hidden" aria-label="{{ $t['academic_year'] }} term {{ $t['semester'] }}">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-paper/60 px-5 py-3"><h2 class="font-semibold">{{ $t['academic_year'] }} · Term {{ $t['semester'] }}</h2><p class="text-sm text-ink-muted">GPA <b class="text-ink">{{ number_format($t['gpa'] ?? 0, 2) }}</b> · CGPA <b class="text-ink">{{ number_format($t['cgpa'] ?? 0, 2) }}</b> · {{ $t['units'] }} units</p></div>
        <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Code</th><th>Course</th><th class="num">Units</th><th class="num">Score</th><th>Grade</th><th class="num">Points</th></tr></thead><tbody>
            @foreach($t['results'] as $r)<tr><td class="font-medium text-ink">{{ $r->course?->code }}</td><td>{{ $r->course?->name }}</td><td class="num">{{ $r->credit_hours }}</td><td class="num">{{ $r->total_score }}</td><td class="font-semibold text-ink">{{ $r->grade }}</td><td class="num">{{ number_format((float) $r->grade_points, 2) }}</td></tr>@endforeach
        </tbody></table></div>
    </section>
@empty
    <x-empty title="No published results yet" icon="file-text">Results appear here as soon as your institution publishes them.</x-empty>
@endforelse
<p class="mt-6 text-xs text-ink-muted">This page is an unofficial statement for your reference. An official transcript is issued and signed by your institution's registry.</p>
@endsection
