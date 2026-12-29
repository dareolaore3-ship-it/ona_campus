@php $tone = $insight->getSeverityColor(); @endphp
<li class="relative flex gap-4 px-5 py-4 {{ ! $insight->is_read ? 'bg-primary-50/40' : '' }}">
    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ ['danger' => 'bg-danger-600', 'warning' => 'bg-warning-500', 'info' => 'bg-primary-600', 'success' => 'bg-success-600'][$tone] ?? 'bg-ink-muted' }}" aria-hidden="true"></span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="badge-{{ $tone }}">{{ ucfirst((string) $insight->severity) }}</span>
            <span class="badge-secondary capitalize">{{ $insight->category }}</span>
            @unless($insight->is_read)<span class="badge-info">New</span>@endunless
            @if($insight->is_actioned)<span class="badge-success">Actioned</span>@endif
        </div>
        <a href="{{ route('ai-insights.show', $insight) }}" class="mt-1.5 block font-medium text-ink after:absolute after:inset-0 hover:underline">{{ $insight->title }}</a>
        <p class="mt-1 line-clamp-2 text-sm text-ink-muted">{{ $insight->content }}</p>
        <p class="mt-1.5 text-xs text-ink-muted">@if($insight->student){{ $insight->student->user?->name }} · @endif{{ $insight->getTimeAgo() }}</p>
    </div>
</li>
