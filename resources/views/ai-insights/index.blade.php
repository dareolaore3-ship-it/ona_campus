@extends('layouts.app')
@section('title', 'All insights · ' . institution_name())
@php $filtered = collect(request()->only(['category', 'severity']))->filter()->isNotEmpty(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Analytics" title="All insights" subtitle="Rule-based signals from grades and attendance, newest first.">
        <a href="{{ route('ai-insights.index', array_merge(request()->only(['category', 'severity']), ['mark_read' => 1])) }}" class="btn-secondary"><x-icon name="check-check" class="h-4 w-4" /> Mark all read</a>
    </x-page-header>

    <form method="GET" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end" role="search" aria-label="Filter insights">
        <div><label for="category" class="form-label">Category</label><select id="category" name="category" class="form-input"><option value="">All categories</option>@foreach($categories as $cat)<option value="{{ $cat }}" @selected(request('category') == $cat)>{{ ucfirst($cat) }}</option>@endforeach</select></div>
        <div><label for="severity" class="form-label">Severity</label><select id="severity" name="severity" class="form-input"><option value="">Any</option>@foreach(['info', 'low', 'medium', 'high', 'critical'] as $s)<option value="{{ $s }}" @selected(request('severity') == $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="flex gap-2"><button type="submit" class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if($filtered)<a href="{{ route('ai-insights.index') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($insights->isEmpty())
        <x-empty :title="$filtered ? 'No insights match these filters' : 'No insights yet'" icon="lightbulb" />
    @else
        <div class="card"><ul class="divide-y divide-line" role="list">@foreach($insights as $insight)@include('ai-insights.partials.item')@endforeach</ul></div>
        {{ $insights->links() }}
    @endif
</div>
@endsection
