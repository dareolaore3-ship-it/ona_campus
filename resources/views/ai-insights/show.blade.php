@extends('layouts.app')
@section('title', $insight->title . ' · ' . institution_name())
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <a href="{{ route('ai-insights.index') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink"><x-icon name="arrow-left" class="h-4 w-4" /> All insights</a>
    <article class="card">
        <div class="card-body space-y-5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="badge-{{ $insight->getSeverityColor() }}">{{ ucfirst((string) $insight->severity) }}</span>
                <span class="badge-secondary capitalize">{{ $insight->category }}</span>
                @if($insight->is_actioned)<span class="badge-success">Actioned</span>@endif
            </div>
            <div>
                <h1 class="font-display text-2xl font-semibold text-ink">{{ $insight->title }}</h1>
                <p class="mt-1 text-sm text-ink-muted">@if($insight->student){{ $insight->student->user?->name }} · {{ $insight->student->student_id }} · @endif{{ $insight->created_at?->format('j M Y, H:i') }}</p>
            </div>
            <p class="leading-7 text-ink-soft">{{ $insight->content }}</p>

            @php $metrics = collect($insight->metrics ?? [])->reject(fn ($v) => is_array($v)); @endphp
            @if($metrics->isNotEmpty())
                <section aria-labelledby="m-h"><h2 id="m-h" class="mb-3 text-sm font-semibold text-ink">Figures behind it</h2>
                    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3">@foreach($metrics as $key => $value)<div class="metric"><dt class="metric-label capitalize">{{ str_replace('_', ' ', $key) }}</dt><dd class="metric-value !text-xl">{{ is_numeric($value) ? (floor($value) == $value ? number_format($value) : number_format($value, 2)) : $value }}</dd></div>@endforeach</dl>
                </section>
            @endif

            @if($insight->recommendations)
                <section aria-labelledby="r-h"><h2 id="r-h" class="mb-3 text-sm font-semibold text-ink">Suggested next steps</h2>
                    <ul class="space-y-2" role="list">@foreach($insight->recommendations as $rec)<li class="flex items-start gap-2.5 text-sm text-ink-soft"><x-icon name="arrow-right" class="mt-0.5 h-4 w-4 shrink-0 text-primary-600" />{{ $rec }}</li>@endforeach</ul>
                </section>
            @endif
        </div>
        @unless($insight->is_actioned)
            <form method="POST" action="{{ route('ai-insights.actioned', $insight) }}" class="flex items-center justify-between gap-3 border-t border-line px-5 py-4">
                @csrf
                <p class="text-sm text-ink-muted">Done something about it? Mark it so others know.</p>
                <button type="submit" class="btn-primary">Mark as actioned</button>
            </form>
        @endunless
    </article>
</div>
@endsection
