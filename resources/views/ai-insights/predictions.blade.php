@extends('layouts.app')
@section('title', 'Risk list · ' . institution_name())
@php $order = ['high' => 0, 'medium' => 1, 'low' => 2]; $sorted = collect($predictions)->sortBy(fn ($p) => $order[$p['risk_level']] ?? 3); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Analytics" title="Students at risk" subtitle="Ranked by fixed rules on CGPA and attendance. The projected GPA is a simple trend from recorded results, not a forecast to act on alone." />
    @if($sorted->isEmpty())
        <x-empty title="No active students to assess" icon="users" />
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Students by risk</caption>
                <thead><tr><th scope="col">Student</th><th scope="col">Risk</th><th scope="col" class="num">Projected GPA</th><th scope="col">Suggested next steps</th></tr></thead>
                <tbody>
                    @foreach($sorted as $prediction)
                        <tr>
                            <td><span class="font-medium text-ink">{{ $prediction['student']->user?->name }}</span><span class="block font-mono text-xs text-ink-muted">{{ $prediction['student']->student_id }}</span></td>
                            <td><span class="badge-{{ ['high' => 'danger', 'medium' => 'warning', 'low' => 'success'][$prediction['risk_level']] ?? 'secondary' }}">{{ ucfirst($prediction['risk_level']) }}</span></td>
                            <td class="num">{{ number_format($prediction['predicted_gpa'], 2) }}</td>
                            <td class="max-w-md text-sm">{{ implode(' · ', $prediction['recommendations']) ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
