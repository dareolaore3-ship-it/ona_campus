@extends('layouts.app')
@section('title', 'My attendance')
@php($breadcrumbs = ['Attendance' => null])
@section('content')
<x-page-header eyebrow="Learning" title="My attendance" :subtitle="'Taken from your lecturers\' registers. Your institution expects at least ' . $threshold . '%. Excused absences do not count against you.'">
    <a href="{{ route('student.attendance') }}" class="btn-ghost">Day-by-day records</a>
</x-page-header>
<div class="mb-8 grid gap-4 sm:grid-cols-4 motion-stagger">
    <x-stat label="Overall" :value="$overall['percentage'] !== null ? $overall['percentage'] . '%' : '—'" icon="clipboard-check" />
    <x-stat label="Present" :value="$overall['present']" icon="circle-check" />
    <x-stat label="Late" :value="$overall['late']" icon="timer" />
    <x-stat label="Absent" :value="$overall['absent']" icon="circle-x" tone="accent" />
</div>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @forelse($rows as $row)
        @php($pct = $row['summary']['percentage'])
        <article class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-accent-600">{{ $row['course']->code }}</p>
            <h2 class="font-semibold">{{ $row['course']->name }}</h2>
            <div class="mt-4 flex items-end justify-between"><span class="font-display text-3xl font-semibold {{ $pct !== null && $pct < $threshold ? 'text-danger-700' : 'text-ink' }}">{{ $pct !== null ? $pct . '%' : '—' }}</span><span class="text-xs text-ink-muted">{{ $row['summary']['total'] }} classes</span></div>
            <div class="progress-track mt-3" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct ?? 0 }}" aria-label="Attendance in {{ $row['course']->code }}"><div class="progress-value {{ $pct !== null && $pct < $threshold ? '!bg-danger-500' : '' }}" style="width: {{ $pct ?? 0 }}%"></div></div>
            @if($pct !== null && $pct < $threshold)<p class="mt-3 text-xs font-medium text-danger-700">Below the required {{ $threshold }}%.</p>@endif
        </article>
    @empty
        <x-empty title="No registered courses" icon="book-open" class="md:col-span-3" />
    @endforelse
</div>
@endsection
