@extends('layouts.app')
@section('title', $student->user?->name . ' · ' . institution_name())
@php $fmt = fn ($v) => $v !== null ? number_format((float) $v, 2) : '—'; @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="My children" :title="$student->user?->name" :subtitle="$student->student_id . ' · ' . ($student->department?->name ?? 'No department') . ' · ' . $student->year . '00 level'">
        <a href="{{ route('parent.children.timetable', $student) }}" class="btn-secondary"><x-icon name="calendar-days" class="h-4 w-4" /> Timetable</a>
        <a href="{{ route('parent.attendance-reports', ['student_id' => $student->id]) }}" class="btn-ghost">Attendance</a>
        <a href="{{ route('parent.academic-report', ['student_id' => $student->id]) }}" class="btn-ghost">Report</a>
    </x-page-header>

    <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="CGPA" :value="$fmt($performance['cgpa'])" icon="trending-up" :hint="$performance['academic_status']" />
        <x-stat label="This semester GPA" :value="$fmt($currentGPA)" icon="calendar-check" :hint="number_format($performance['registered_courses']) . ' courses registered'" />
        <x-stat label="Attendance" :value="$attendanceStats['total'] ? $attendanceStats['rate'] . '%' : '—'" icon="clipboard-check" :hint="number_format($attendanceStats['total']) . ' classes recorded'" />
        <x-stat label="Fees outstanding" :value="money($feeSummary['outstanding'], $currency)" icon="receipt" tone="accent" :hint="$feeSummary['overdue'] ? $feeSummary['overdue'] . ' overdue ' . \Illuminate\Support\Str::plural('invoice', $feeSummary['overdue']) : 'Nothing overdue'" />
    </section>

    <div class="grid gap-6 lg:grid-cols-[1.3fr_1fr]">
        <section class="card" aria-labelledby="res-h">
            <div class="card-header"><h2 id="res-h" class="card-title">Latest published results</h2><a href="{{ route('parent.academic-progress', ['student_id' => $student->id]) }}" class="link text-sm">Full progress</a></div>
            @if($recentResults->isEmpty())
                <div class="card-body"><x-empty title="No results published yet" icon="notebook-pen">You will see results as soon as the institution publishes them.</x-empty></div>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach($recentResults as $result)
                        <li class="list-row"><span class="min-w-0"><span class="block truncate text-sm text-ink">{{ $result->course?->code }} · {{ $result->course?->name }}</span><span class="block text-xs text-ink-muted">Semester {{ $result->semester }} · {{ $result->academic_year }}</span></span><span class="flex items-center gap-3"><span class="text-sm tabular-nums text-ink-soft">{{ $result->total_score ?? '—' }}</span><span class="badge-{{ $result->getGradeColor() }} min-w-8 justify-center">{{ $result->grade ?? '—' }}</span></span></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card" aria-labelledby="fees-h">
            <div class="card-header"><h2 id="fees-h" class="card-title">Fees</h2><a href="{{ route('parent.fees') }}" class="link text-sm">Invoices &amp; pay</a></div>
            <div class="card-body space-y-4">
                <dl class="kv"><dt>Billed</dt><dd class="tabular-nums">{{ money($feeSummary['billed'], $currency) }}</dd><dt>Paid (verified)</dt><dd class="tabular-nums">{{ money($feeSummary['paid'], $currency) }}</dd><dt>Outstanding</dt><dd class="tabular-nums">{{ money($feeSummary['outstanding'], $currency) }}</dd></dl>
                @if($feeSummary['open']->isNotEmpty())
                    <ul class="space-y-2 border-t border-line pt-4" role="list">
                        @foreach($feeSummary['open']->take(4) as $invoice)
                            <li class="flex items-center justify-between gap-3 text-sm"><span><span class="font-mono text-xs">{{ $invoice->number }}</span><span class="block text-xs text-ink-muted">{{ $invoice->due_date ? 'Due ' . $invoice->due_date->format('j M Y') : 'No due date' }}</span></span><span class="flex items-center gap-2"><span class="tabular-nums text-ink">{{ money($invoice->balance(), $currency) }}</span>@if($invoice->isOverdue())<span class="badge-danger">Overdue</span>@endif</span></li>
                        @endforeach
                    </ul>
                @elseif($feeSummary['billed'] > 0)
                    <p class="text-sm text-success-700">All invoices are paid.</p>
                @else
                    <p class="text-sm text-ink-muted">No invoices issued yet.</p>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
