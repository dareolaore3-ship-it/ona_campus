@extends('layouts.app')
@section('title', 'Attendance registers')
@php($breadcrumbs = ['Attendance registers' => null])
@section('content')
<x-page-header eyebrow="Teaching" title="Attendance registers" subtitle="Open a register for a class meeting, mark everyone in one go, and correct records later with a reason." />
<div class="grid gap-6 xl:grid-cols-[1fr_24rem]">
    <section class="space-y-4" aria-label="Your courses">
        @forelse($courses as $course)
            <form method="POST" action="{{ route('lecturer.registers.open', $course) }}" class="card flex flex-col gap-4 p-5 lg:flex-row lg:items-end">
                @csrf
                <div class="flex-1"><p class="text-xs font-semibold uppercase tracking-wider text-accent-600">{{ $course->code }}</p><p class="font-display text-lg font-semibold">{{ $course->name }}</p></div>
                <div><label class="form-label" for="d-{{ $course->id }}">Date</label><input id="d-{{ $course->id }}" type="date" name="date" max="{{ $today }}" value="{{ $today }}" class="form-input" required></div>
                <div><label class="form-label" for="t-{{ $course->id }}">Start</label><input id="t-{{ $course->id }}" type="time" name="starts_at" class="form-input w-32"></div>
                <div class="lg:w-56"><label class="form-label" for="tp-{{ $course->id }}">Topic</label><input id="tp-{{ $course->id }}" name="topic" class="form-input" placeholder="Optional"></div>
                <button class="btn-primary"><x-icon name="clipboard-check" class="h-4 w-4" /> Open register</button>
            </form>
        @empty
            <x-empty title="No courses allocated" icon="book-open">Your administrator allocates courses to you.</x-empty>
        @endforelse
    </section>
    <section class="card" aria-labelledby="recent-h">
        <div class="card-header"><h2 id="recent-h" class="card-title">Recent registers</h2></div>
        <ul class="divide-y divide-line" role="list">
            @forelse($sessions as $s)
                <li><a class="flex items-center justify-between px-5 py-3 text-sm hover:bg-paper" href="{{ route('lecturer.registers.show', $s) }}"><span><span class="font-medium">{{ $s->course->code }}</span> · {{ $s->date->format('D j M') }}</span>@if($s->closed_at)<span class="badge-success">{{ $s->records_count }} marked</span>@else<span class="badge-warning">Not marked</span>@endif</a></li>
            @empty
                <li class="px-5 py-4 text-sm text-ink-muted">No registers yet.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
