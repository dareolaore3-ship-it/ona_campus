@extends('layouts.app')
@section('title', 'Accommodation · ' . institution_name())
@section('content')
<x-page-header eyebrow="Campus life" title="Accommodation" subtitle="Your hostel allocations. Contact the student affairs office through Help & support to request a change." />
@if($allocations->isEmpty())
    <x-empty title="You have no room allocation" icon="bed-double" />
@else
    <div class="grid gap-4 md:grid-cols-2">
        @foreach($allocations as $a)
            <div class="card p-5 {{ $a->vacated_at ? 'opacity-70' : '' }}">
                <p class="text-xs font-semibold text-primary-700">{{ $a->academic_year }}</p>
                <p class="mt-1 font-display text-xl font-semibold text-ink">{{ $a->room?->hostel?->name }}, room {{ $a->room?->number }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ $a->vacated_at ? 'Vacated ' . $a->vacated_at->format('j M Y') : 'Allocated ' . $a->created_at->format('j M Y') }}</p>
            </div>
        @endforeach
    </div>
@endif
@endsection
