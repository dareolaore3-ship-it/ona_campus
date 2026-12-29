@extends('layouts.app')
@section('title', 'Enquiries · ' . institution_name())
@section('content')
<div class="space-y-6">
<x-page-header eyebrow="Department officer" title="Enquiries" subtitle="Messages sent through your institution's public contact form. Mark each one as you handle it." />
@if($enquiries->isEmpty())
    <x-empty title="No enquiries yet" icon="inbox" />
@else
<div class="table-wrap"><table class="data-table"><caption class="sr-only">Enquiries</caption><thead><tr><th scope="col">From</th><th scope="col">Subject</th><th scope="col">Received</th><th scope="col">Status</th></tr></thead><tbody>
@foreach($enquiries as $q)
    <tr><td><span class="font-medium text-ink">{{ $q->name }}</span><a class="link block text-xs" href="mailto:{{ $q->email }}">{{ $q->email }}</a></td><td><span class="text-ink">{{ $q->subject }}</span><span class="block max-w-md text-xs text-ink-muted">{{ \Illuminate\Support\Str::limit($q->message, 140) }}</span></td><td class="whitespace-nowrap text-xs">{{ $q->created_at?->format('j M Y') }}</td>
    <td><form method="POST" action="{{ route('department.officer.enquiries.update', $q) }}" class="flex items-center gap-2">@csrf @method('PUT')<label class="sr-only" for="eq-{{ $q->id }}">Status</label><select id="eq-{{ $q->id }}" name="status" class="form-input !min-h-8">@foreach(\App\Models\Enquiry::STATUSES as $k => $label)<option value="{{ $k }}" @selected($q->status === $k)>{{ $label }}</option>@endforeach</select><button class="btn-secondary btn-sm">Save</button></form></td></tr>
@endforeach
</tbody></table></div>
{{ $enquiries->links() }}
@endif
</div>
@endsection
