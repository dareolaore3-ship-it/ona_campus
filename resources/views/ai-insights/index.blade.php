@extends('layouts.app')

@section('title', 'AI Insights · ' . institution_name())

@section('content')
<div class="animate-fade-in">
    <div class="page-header">
        <h1 class="page-title">AI Insights</h1>
        <p class="page-subtitle">Intelligent analytics and recommendations</p>
    </div>

    <!-- Filters -->
    <div class="card p-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-4">
            <select name="category" class="form-input w-auto">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                @endforeach
            </select>
            <select name="severity" class="form-input w-auto">
                <option value="">All Severities</option>
                <option value="info" {{ request('severity') == 'info' ? 'selected' : '' }}>Info</option>
                <option value="low" {{ request('severity') == 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ request('severity') == 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ request('severity') == 'high' ? 'selected' : '' }}>High</option>
                <option value="critical" {{ request('severity') == 'critical' ? 'selected' : '' }}>Critical</option>
            </select>
            <button type="submit" class="btn-primary btn-sm">Filter</button>
            <a href="{{ route('ai-insights.index', ['mark_read' => 1]) }}" class="btn-secondary btn-sm">Mark All Read</a>
        </form>
    </div>

    <!-- Insights List -->
    <div class="space-y-3">
        @forelse($insights as $insight)
            <div class="card card-hover {{ !$insight->is_read ? 'border-l-4 border-l-primary-500' : '' }}">
                <div class="p-5 flex items-start gap-4">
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
                            @if($insight->is_actioned)
                                <span class="badge-success text-[10px]">Actioned</span>
                            @endif
                        </div>
                        <a href="{{ route('ai-insights.show', $insight) }}" class="text-base font-semibold text-secondary-800 hover:text-primary-600 transition-colors">
                            {{ $insight->title }}
                        </a>
                        <p class="text-sm text-secondary-500 mt-1">{{ $insight->content }}</p>
                        @if($insight->recommendations)
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach($insight->recommendations as $rec)
                                    <span class="text-xs px-2 py-1 rounded-full bg-primary-50 text-primary-700">{{ $rec }}</span>
                                @endforeach
                            </div>
                        @endif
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
            <div class="card p-12 text-center">
                <svg class="w-12 h-12 text-secondary-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <p class="text-secondary-500">No insights found</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $insights->links() }}</div>
</div>
@endsection
