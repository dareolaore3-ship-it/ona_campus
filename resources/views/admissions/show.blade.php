@extends('layouts.app')
@section('title', $application->fullName() . ' · Application')
@php($breadcrumbs = ['Applications' => route('registry.admissions'), $application->reference => null])
@section('content')
<x-page-header :eyebrow="$application->reference" :title="$application->fullName()" :subtitle="($application->programme?->name ?? 'Programme') . ' · received ' . $application->created_at->format('j F Y')">
    <x-status-badge :status="$application->status" />
</x-page-header>
<div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
    <div class="space-y-6">
        <section class="card card-body"><h2 class="card-title mb-4">Applicant</h2>
            <dl class="kv">
                <dt>Email</dt><dd>{{ $application->email }}</dd><dt>Phone</dt><dd>{{ $application->phone ?: '—' }}</dd>
                <dt>Date of birth</dt><dd>{{ $application->date_of_birth?->format('j F Y') ?? '—' }}</dd><dt>Previous school</dt><dd>{{ $application->previous_school ?: '—' }}</dd>
                <dt>Guardian</dt><dd>{{ $application->guardian_name ?: '—' }} {{ $application->guardian_phone }}</dd><dt>Session</dt><dd>{{ $application->academic_year }}</dd>
                <dt>Consent</dt><dd>Privacy notice accepted {{ $application->consent_at->format('j M Y H:i') }}</dd>
            </dl>
            @if($application->statement)<h3 class="mt-5 text-sm font-semibold">Personal statement</h3><p class="mt-1 whitespace-pre-line text-sm text-ink-soft">{{ $application->statement }}</p>@endif
        </section>
        <section class="card"><div class="card-header"><h2 class="card-title">Documents</h2></div>
            <ul class="divide-y divide-line" role="list">@forelse($application->documents as $d)<li class="flex items-center justify-between px-5 py-3 text-sm"><span>{{ $d->label }}<span class="block text-xs text-ink-muted">{{ $d->original_name }} · {{ number_format($d->size / 1024) }} KB</span></span><a class="btn-ghost btn-sm" href="{{ route('registry.admissions.document', [$application, $d]) }}"><x-icon name="download" class="h-4 w-4" /> Open</a></li>@empty<li class="px-5 py-4 text-sm text-ink-muted">No documents uploaded.</li>@endforelse</ul>
        </section>
        <section class="card"><div class="card-header"><h2 class="card-title">History</h2></div>
            <ol class="divide-y divide-line" role="list">@foreach($application->statusChanges as $c)<li class="px-5 py-3 text-sm"><span class="font-medium">{{ $statuses[$c->to_status] ?? $c->to_status }}</span>@if($c->note) — {{ $c->note }}@endif<span class="block text-xs text-ink-muted">{{ $c->created_at->format('j M Y H:i') }} · {{ $c->changer?->name ?? 'Applicant' }}</span></li>@endforeach</ol>
        </section>
    </div>
    <aside class="space-y-6">
        @if($application->status === 'admitted')
            <form method="POST" action="{{ route('registry.admissions.enrol', $application) }}" class="card card-body">@csrf
                <h2 class="card-title">Create student record</h2><p class="mb-3 mt-1 text-sm text-ink-muted">Creates the student account with a new student number. The applicant sets their own password from a secure link.</p>
                <button class="btn-accent w-full">Enrol applicant</button></form>
        @elseif($application->student)
            <div class="card card-body"><h2 class="card-title">Enrolled</h2><p class="mt-1 text-sm">Student number <b>{{ $application->student->student_id }}</b>.</p><a class="link mt-2 inline-block text-sm" href="{{ route('registry.students.show', $application->student) }}">Open student record</a></div>
        @endif
        @if(! in_array($application->status, ['enrolled', 'withdrawn'], true))
        <form method="POST" action="{{ route('registry.admissions.status', $application) }}" class="card card-body space-y-3">@csrf
            <h2 class="card-title">Decision</h2>
            <div><label class="form-label" for="to">Move to</label><select id="to" name="status" class="form-input">@foreach(\App\Models\AdmissionApplication::TRANSITIONS[$application->status] ?? [] as $to)@if($to !== 'enrolled')<option value="{{ $to }}">{{ $statuses[$to] }}</option>@endif @endforeach</select></div>
            <div><label class="form-label" for="note">Note to file</label><textarea id="note" name="note" rows="3" class="form-input" aria-describedby="note-help"></textarea><p id="note-help" class="form-help">Internal only. The applicant is emailed the new status at {{ $application->email }}, without this note.</p></div>
            <button class="btn-primary w-full">Save decision</button>
        </form>
        @endif
    </aside>
</div>
@endsection
