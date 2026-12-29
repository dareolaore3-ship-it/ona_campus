@extends('layouts.app')
@section('title', 'Insight Details · ' . institution_name())
@section('content')
<div class="animate-fade-in max-w-3xl mx-auto">
    <a href="{{ url()->previous() }}" class="inline-flex items-center gap-1 text-sm text-secondary-500 hover:text-primary-600 mb-4">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Back
    </a>
    <div class="card">
        <div class="p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="badge-{{ $insight->getSeverityColor() }}">{{ strtoupper($insight->severity) }}</span>
                <span class="badge-secondary capitalize">{{ $insight->category }}</span>
                @if($insight->is_actioned)<span class="badge-success">Actioned</span>@endif
            </div>
            <h1 class="text-xl font-bold text-secondary-900 mb-3">{{ $insight->title }}</h1>
            <p class="text-secondary-700 leading-relaxed">{{ $insight->content }}</p>
            @if($insight->metrics)
                <div class="mt-6">
                    <h3 class="font-semibold text-secondary-800 mb-3">Metrics</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($insight->metrics as $key => $value)
                            @if(!is_array($value))
                                <div class="p-3 rounded-lg bg-secondary-50">
                                    <p class="text-xs text-secondary-400 capitalize">{{ str_replace('_', ' ', $key) }}</p>
                                    <p class="text-sm font-medium text-secondary-800">{{ is_numeric($value) ? number_format($value, 2) : $value }}</p>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
            @if($insight->recommendations)
                <div class="mt-6">
                    <h3 class="font-semibold text-secondary-800 mb-3">Recommendations</h3>
                    <ul class="space-y-2">
                        @foreach($insight->recommendations as $rec)
                            <li class="flex items-start gap-2 text-sm text-secondary-600">
                                <svg class="w-4 h-4 text-primary-500 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ $rec }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(!$insight->is_actioned)
                <form method="POST" action="{{ route('ai-insights.actioned', $insight) }}" class="mt-6 pt-6 border-t border-secondary-100">
                    @csrf
                    <button type="submit" class="btn-success btn-sm">Mark as Actioned</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
