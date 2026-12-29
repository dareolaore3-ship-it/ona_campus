@extends('layouts.app')
@section('title', 'Enquiries · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Communication" title="Enquiries" :subtitle="'Messages sent through the ' . (auth()->user()->isSuperAdmin() ? 'product contact form' : 'contact form on your public website') . '. Reply by email, then update the status so colleagues know.'" />

    <form method="GET" action="{{ route($indexRoute) }}" class="flex flex-wrap items-end gap-2" aria-label="Filter enquiries">
        <div><label for="status-filter" class="form-label">Status</label><select id="status-filter" name="status" class="form-input" onchange="this.form.submit()"><option value="">All</option>@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
        <noscript><button class="btn-secondary">Filter</button></noscript>
    </form>

    @if($enquiries->isEmpty())
        <x-empty title="No enquiries" icon="inbox">New messages will appear here.</x-empty>
    @else
        <ul class="card divide-y divide-line" role="list">
            @foreach($enquiries as $enquiry)
                <li class="px-5 py-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2"><h2 class="font-medium text-ink">{{ $enquiry->subject }}</h2><x-status-badge :status="$enquiry->status" /></div>
                            <p class="mt-1 text-sm text-ink-muted">{{ $enquiry->name }} · <a href="mailto:{{ $enquiry->email }}?subject={{ rawurlencode('Re: ' . $enquiry->subject) }}" class="link">{{ $enquiry->email }}</a>@if($enquiry->organisation) · {{ $enquiry->organisation }}@endif · <time datetime="{{ $enquiry->created_at->toIso8601String() }}">{{ $enquiry->created_at->format('j M Y, g:i a') }}</time></p>
                        </div>
                        <form method="POST" action="{{ route($statusRoute, $enquiry) }}" class="flex shrink-0 items-center gap-2">
                            @csrf
                            <label for="status-{{ $enquiry->id }}" class="sr-only">Status for {{ $enquiry->subject }}</label>
                            <select id="status-{{ $enquiry->id }}" name="status" class="form-input !min-h-8 !py-1 text-xs">@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected($enquiry->status === $value)>{{ $label }}</option>@endforeach</select>
                            <button type="submit" class="btn-secondary btn-sm">Update</button>
                        </form>
                    </div>
                    <p class="mt-3 max-w-3xl whitespace-pre-line text-sm leading-6 text-ink-soft">{{ $enquiry->message }}</p>
                </li>
            @endforeach
        </ul>
        {{ $enquiries->links() }}
    @endif
</div>
@endsection
