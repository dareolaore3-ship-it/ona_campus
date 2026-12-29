@extends('layouts.app')
@section('title', 'Enquiries · ' . institution_name())
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Enquiries</h1><p class="page-subtitle">Messages sent through the {{ auth()->user()->isSuperAdmin() ? 'product contact form' : 'contact form on your public page' }}. Reply by email; mark each one as you go.</p></div>
    <form method="GET" action="{{ route($indexRoute) }}" class="flex items-center gap-2">
        <label for="status-filter" class="sr-only">Filter by status</label>
        <select id="status-filter" name="status" class="form-input" onchange="this.form.submit()"><option value="">All</option>@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
        <noscript><button class="btn-secondary btn-sm">Filter</button></noscript>
    </form>
</div>
<div class="space-y-3">
@forelse($enquiries as $enquiry)
    <article class="card p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h2 class="text-base font-bold text-secondary-900">{{ $enquiry->subject }}</h2>
                <p class="mt-1 text-sm text-secondary-600">{{ $enquiry->name }} · <a href="mailto:{{ $enquiry->email }}" class="text-primary-700 underline">{{ $enquiry->email }}</a>@if($enquiry->organisation) · {{ $enquiry->organisation }}@endif · {{ $enquiry->created_at->format('j M Y, g:i a') }}</p>
            </div>
            <form method="POST" action="{{ route($statusRoute, $enquiry) }}" class="flex items-center gap-2">
                @csrf
                <label for="status-{{ $enquiry->id }}" class="sr-only">Status</label>
                <select id="status-{{ $enquiry->id }}" name="status" class="form-input py-1.5 text-xs">@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected($enquiry->status === $value)>{{ $label }}</option>@endforeach</select>
                <button type="submit" class="btn-secondary btn-sm">Update</button>
            </form>
        </div>
        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-secondary-700">{{ $enquiry->message }}</p>
    </article>
@empty
    <div class="empty-state"><p class="font-semibold text-secondary-800">No enquiries</p><p class="mt-1 text-sm text-secondary-500">New messages will appear here.</p></div>
@endforelse
</div>
<div class="mt-6">{{ $enquiries->links() }}</div>
@endsection
