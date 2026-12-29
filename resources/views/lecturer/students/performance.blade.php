@extends('layouts.app')
@section('title', $student->user?->name . ' · ' . institution_name())
@php
    $counts = $attendance->countBy('status');
    $countable = $attendance->where('status', '!=', 'excused')->count();
    $rate = $countable ? round(($counts->get('present', 0) + $counts->get('late', 0)) / $countable * 100) : null;
@endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Teaching" :title="$student->user?->name" :subtitle="$student->student_id . ' · ' . ($student->department?->name ?? 'No department') . ' · in your courses only'">
        <a href="{{ route('lecturer.messages', ['with' => $student->user_id]) }}" class="btn-secondary"><x-icon name="mail" class="h-4 w-4" /> Message</a>
    </x-page-header>
    <section aria-label="Attendance in your classes" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Attendance rate" :value="$rate !== null ? $rate . '%' : '—'" icon="clipboard-check" hint="Excused absences not counted" />
        <x-stat label="Present" :value="$counts->get('present', 0)" icon="circle-check" />
        <x-stat label="Late" :value="$counts->get('late', 0)" icon="clock" />
        <x-stat label="Absent" :value="$counts->get('absent', 0)" icon="circle-x" tone="accent" />
    </section>
    <section aria-labelledby="res-h">
        <h2 id="res-h" class="section-title mb-3">Published results you recorded</h2>
        @if($results->isEmpty())
            <x-empty title="No published results" icon="notebook-pen" />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th scope="col">Course</th><th scope="col">Session</th><th scope="col" class="num">Total</th><th scope="col">Grade</th></tr></thead><tbody>
                @foreach($results as $result)<tr><td><span class="font-mono text-xs text-ink-muted">{{ $result->course?->code }}</span> <span class="text-ink">{{ $result->course?->name }}</span></td><td>Sem {{ $result->semester }} · {{ $result->academic_year }}</td><td class="num">{{ $result->total_score ?? '—' }}</td><td><span class="badge-{{ $result->getGradeColor() }}">{{ $result->grade ?? '—' }}</span></td></tr>@endforeach
            </tbody></table></div>
        @endif
    </section>
</div>
@endsection
