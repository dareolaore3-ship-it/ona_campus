@extends('layouts.app')
@section('title', 'Insights · ' . institution_name())
@php $canGenerate = auth()->user()->isSuperAdmin() || auth()->user()->isUniversityAdmin(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Analytics" title="Insights" subtitle="Signals worked out from recorded grades and attendance using fixed rules, such as a CGPA below 2.0 or attendance under 75%. They point to students worth a conversation; they are not predictions from a trained model.">
        @if($canGenerate)
            <form method="POST" action="{{ route('ai-insights.generate') }}">@csrf<button type="submit" class="btn-primary"><x-icon name="refresh-cw" class="h-4 w-4" /> Refresh insights</button></form>
        @endif
        <a href="{{ route('ai-insights.index') }}" class="btn-secondary">All insights</a>
        @if($canGenerate)<a href="{{ route('ai-insights.predictions') }}" class="btn-ghost">Risk list</a>@endif
    </x-page-header>

    <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Showing" :value="number_format($summary['total'])" icon="lightbulb" />
        <x-stat label="Unread" :value="number_format($summary['unread'])" icon="mail" />
        <x-stat label="High or critical" :value="number_format($summary['high_priority'])" icon="triangle-alert" tone="accent" />
        <x-stat label="Actioned" :value="number_format($summary['actioned'])" icon="circle-check" />
    </section>

    <section class="card" aria-labelledby="recent-h">
        <div class="card-header"><h2 id="recent-h" class="card-title">{{ $canGenerate ? 'Unread, high priority' : 'Latest' }}</h2><a href="{{ route('ai-insights.index') }}" class="link text-sm">See all</a></div>
        @if($insights->isEmpty())
            <div class="card-body"><x-empty title="Nothing needs attention" icon="lightbulb">@if($canGenerate)Refresh insights after results or attendance change to re-check every student.@else Insights appear here when grades or attendance cross a threshold.@endif</x-empty></div>
        @else
            <ul class="divide-y divide-line" role="list">@foreach($insights as $insight)@include('ai-insights.partials.item')@endforeach</ul>
        @endif
    </section>
</div>
@endsection
