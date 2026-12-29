@extends('layouts.app')
@section('title', $student->user->name . ' · Student record')
@php($breadcrumbs = ['Students' => auth()->user()->isUniversityAdmin() ? route('universityadmin.students') : route('registry.dashboard'), $student->student_id => null])
@section('content')
<x-page-header :eyebrow="$student->student_id" :title="$student->user->name" :subtitle="trim(($student->programme?->name ?? $student->department?->name ?? 'No department') . ' · Level ' . $student->year . ' · Semester ' . $student->semester)">
    <x-status-badge :status="$student->enrollment_status" />
</x-page-header>

<div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4 motion-stagger">
    <x-stat label="CGPA" :value="$cgpa !== null ? number_format($cgpa, 2) : '—'" icon="award" :hint="$scale ? 'out of ' . number_format($scale->max_point, 1) . ' · ' . $classification : 'No grading scale configured'" />
    <x-stat label="Units passed" :value="array_sum(array_column($terms, 'units_passed')) . ' / ' . array_sum(array_column($terms, 'units'))" icon="book-marked" />
    <x-stat label="Attendance" :value="$attendance['percentage'] !== null ? $attendance['percentage'] . '%' : '—'" icon="clipboard-check" :hint="$attendance['total'] . ' register entries'" />
    <x-stat label="Outstanding fees" :value="number_format($invoices->whereNull('cancelled_at')->sum(fn ($i) => $i->balance()), 2)" icon="wallet" tone="accent" />
</div>

<div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
    <div class="space-y-6">
        <section class="card" aria-labelledby="t-h">
            <div class="card-header"><h2 id="t-h" class="card-title">Academic history (published results)</h2></div>
            @forelse($terms as $t)
                <div class="border-b border-line last:border-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-paper/60 px-5 py-2.5 text-sm"><span class="font-semibold">{{ $t['academic_year'] }} · Term {{ $t['semester'] }}</span><span class="text-ink-muted">GPA <b class="text-ink">{{ number_format($t['gpa'] ?? 0, 2) }}</b> · CGPA <b class="text-ink">{{ number_format($t['cgpa'] ?? 0, 2) }}</b></span></div>
                    <table class="data-table"><tbody>
                        @foreach($t['results'] as $r)<tr><td class="w-24 font-medium text-ink">{{ $r->course?->code }}</td><td>{{ $r->course?->name }}</td><td class="num">{{ $r->credit_hours }} u</td><td class="num">{{ $r->total_score }}</td><td class="w-12 font-semibold text-ink">{{ $r->grade }}</td></tr>@endforeach
                    </tbody></table>
                </div>
            @empty
                <div class="card-body"><p class="text-sm text-ink-muted">No published results yet.</p></div>
            @endforelse
        </section>
        <section class="card" aria-labelledby="h-h">
            <div class="card-header"><h2 id="h-h" class="card-title">Status history</h2></div>
            <ol class="divide-y divide-line" role="list">
                @forelse($history as $h)
                    <li class="px-5 py-3 text-sm"><span class="font-medium">{{ \Illuminate\Support\Str::headline($h['event'] ?? 'update') }}</span> — {{ $h['note'] ?? '' }}<span class="block text-xs text-ink-muted">{{ $h['at'] ?? '' }} · {{ $h['by'] ?? 'system' }} · level {{ $h['year'] ?? '' }}</span></li>
                @empty
                    <li class="px-5 py-4 text-sm text-ink-muted">No changes recorded.</li>
                @endforelse
            </ol>
        </section>
    </div>
    <aside class="space-y-6">
        <form method="POST" action="{{ route('registry.students.status', $student) }}" class="card card-body space-y-3">@csrf
            <h2 class="card-title">Progression & status</h2>
            <div><label class="form-label" for="act">Action</label><select id="act" name="action" class="form-input">@foreach($actions as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label class="form-label" for="nt">Reason / reference</label><input id="nt" name="note" required class="form-input" placeholder="e.g. Senate approval, end of session"></div>
            <button class="btn-primary">Record</button>
        </form>
        <form method="POST" action="{{ route('registry.students.assign', $student) }}" class="card card-body space-y-3">@csrf @method('PUT')
            <h2 class="card-title">Department & programme</h2>
            <div><label class="form-label" for="dp">Department</label><select id="dp" name="department_id" class="form-input"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($student->department_id === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="form-label" for="pg">Programme</label><select id="pg" name="programme_id" class="form-input"><option value="">—</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected($student->programme_id === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
            <button class="btn-secondary">Save</button>
        </form>
        <section class="card card-body">
            <h2 class="card-title mb-3">Invoices</h2>
            @forelse($invoices as $inv)
                <div class="flex items-center justify-between border-b border-line py-2 text-sm last:border-0"><span>{{ $inv->number }}<span class="block text-xs text-ink-muted">{{ $inv->academic_year }}</span></span><x-status-badge :status="$inv->status" /></div>
            @empty<p class="text-sm text-ink-muted">No invoices.</p>@endforelse
        </section>
    </aside>
</div>
@endsection
