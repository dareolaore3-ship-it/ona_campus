@extends('layouts.app')

@section('title', 'AI Insights Dashboard · ' . institution_name())

@section('content')
<div class="animate-fade-in">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="page-title">AI Insights Dashboard</h1>
            <p class="page-subtitle">Intelligent analytics and predictions</p>
        </div>
        @if(auth()->user()->isSuperAdmin() || auth()->user()->isUniversityAdmin())
            <form method="POST" action="{{ route('ai-insights.generate') }}" class="self-start">
                @csrf
                <button type="submit" class="btn-primary btn-sm">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Generate Insights
                </button>
            </form>
        @endif
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="stat-card card-hover">
            <p class="text-sm text-secondary-500">Total Insights</p>
            <p class="text-2xl font-bold text-secondary-900 mt-1">{{ $summary['total'] }}</p>
        </div>
        <div class="stat-card card-hover">
            <p class="text-sm text-secondary-500">Unread</p>
            <p class="text-2xl font-bold text-primary-600 mt-1">{{ $summary['unread'] }}</p>
        </div>
        <div class="stat-card card-hover">
            <p class="text-sm text-secondary-500">High Priority</p>
            <p class="text-2xl font-bold text-danger-600 mt-1">{{ $summary['high_priority'] }}</p>
        </div>
        <div class="stat-card card-hover">
            <p class="text-sm text-secondary-500">Actioned</p>
            <p class="text-2xl font-bold text-success-600 mt-1">{{ $summary['actioned'] }}</p>
        </div>
    </div>

    <!-- Insights List -->
    <div class="card">
        <div class="px-6 py-4 border-b border-secondary-100 flex items-center justify-between">
            <h3 class="font-semibold text-secondary-800">Recent Insights</h3>
            <a href="{{ route('ai-insights.index') }}" class="text-sm text-primary-600 hover:text-primary-700">View All</a>
        </div>
        <div class="divide-y divide-secondary-100">
            @forelse($insights as $insight)
                <div class="px-6 py-4 hover:bg-secondary-50 transition-colors {{ !$insight->is_read ? 'bg-primary-50/30' : '' }}">
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-lg bg-{{ $insight->getSeverityColor() }}-100 $insight->getSeverityColor() }}-900/30 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-{{ $insight->getSeverityColor() }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="badge-{{ $insight->getSeverityColor() }} text-[10px]">{{ strtoupper($insight->severity) }}</span>
                                <span class="badge-secondary text-[10px] capitalize">{{ $insight->category }}</span>
                                @if(!$insight->is_read)
                                    <span class="badge-primary text-[10px]">New</span>
                                @endif
                            </div>
                            <a href="{{ route('ai-insights.show', $insight) }}" class="text-sm font-medium text-secondary-800 hover:text-primary-600 transition-colors">
                                {{ $insight->title }}
                            </a>
                            <p class="text-xs text-secondary-500 mt-1 line-clamp-2">{{ $insight->content }}</p>
                            <div class="flex items-center gap-3 mt-2 text-xs text-secondary-400">
                                @if($insight->student)
                                    <span>{{ $insight->student->user->name }}</span>
                                @endif
                                <span>{{ $insight->getTimeAgo() }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-6 py-12 text-center">
                    <svg class="w-12 h-12 text-secondary-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <p class="text-secondary-500">No insights generated yet</p>
                    @if(auth()->user()->isSuperAdmin() || auth()->user()->isUniversityAdmin())
                        <form method="POST" action="{{ route('ai-insights.generate') }}" class="mt-4">
                            @csrf
                            <button type="submit" class="btn-primary btn-sm">Generate First Insights</button>
                        </form>
                    @endif
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
