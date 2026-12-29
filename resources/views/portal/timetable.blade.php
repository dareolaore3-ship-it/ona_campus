@extends('layouts.app')
@section('title', $title)
@php($breadcrumbs = ['Timetable' => null])
@section('content')
<x-page-header eyebrow="Timetable" :title="$title" subtitle="Weekly classes and scheduled examinations for registered courses." />
@php($classes = $entries->where('entry_type', '!=', 'exam')->groupBy('day'))
@php($exams = $entries->where('entry_type', 'exam'))
@if($entries->isEmpty())
    <x-empty title="Nothing scheduled yet" icon="calendar-range" />
@else
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day)
        @if(isset($classes[$day]))
        <section class="card"><h2 class="border-b border-line px-5 py-3 font-semibold">{{ $day }}</h2>
            <ul class="divide-y divide-line" role="list">@foreach($classes[$day] as $e)<li class="flex gap-4 px-5 py-3 text-sm"><span class="w-24 shrink-0 tabular-nums text-ink-muted">{{ substr($e->start_time, 0, 5) }}–{{ substr($e->end_time, 0, 5) }}</span><span><span class="font-medium text-ink">{{ $e->course->code }} {{ $e->course->name }}</span><span class="block text-xs text-ink-muted">{{ $e->venue }}@if($e->lecturer?->user) · {{ $e->lecturer->user->name }}@endif</span></span></li>@endforeach</ul>
        </section>
        @endif
    @endforeach
</div>
@if($exams->isNotEmpty())
    <h2 class="mt-10 font-display text-xl font-semibold">Examinations</h2>
    <div class="table-wrap mt-3"><table class="data-table"><thead><tr><th>Date</th><th>Time</th><th>Course</th><th>Venue</th></tr></thead><tbody>@foreach($exams->sortBy('exam_date') as $e)<tr><td>{{ $e->exam_date ? \Illuminate\Support\Carbon::parse($e->exam_date)->format('D j M Y') : $e->day }}</td><td class="tabular-nums">{{ substr($e->start_time, 0, 5) }}–{{ substr($e->end_time, 0, 5) }}</td><td>{{ $e->course->code }} {{ $e->course->name }}</td><td>{{ $e->venue }}</td></tr>@endforeach</tbody></table></div>
@endif
@endif
@endsection
