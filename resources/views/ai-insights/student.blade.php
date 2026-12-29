@extends('layouts.app')
@section('title', 'Insights for ' . $student->user?->name . ' · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Analytics" :title="'Insights for ' . $student->user?->name" :subtitle="$student->student_id . ' · ' . ($student->department?->name ?? 'No department')" />
    @if($insights->isEmpty())
        <x-empty title="No insights for this student" icon="lightbulb">Nothing in their grades or attendance has crossed a threshold.</x-empty>
    @else
        <div class="card"><ul class="divide-y divide-line" role="list">@foreach($insights as $insight)@include('ai-insights.partials.item')@endforeach</ul></div>
        {{ $insights->links() }}
    @endif
</div>
@endsection
