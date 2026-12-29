@extends('layouts.app')
@section('title', 'Applications')
@php($breadcrumbs = ['Registry' => route('registry.dashboard'), 'Applications' => null])
@section('content')
<x-page-header eyebrow="Registry" title="Applications" />
<form method="GET" class="card mb-5 grid gap-3 p-4 sm:grid-cols-4">
    <div class="sm:col-span-2"><label class="form-label" for="q">Search</label><input id="q" name="q" value="{{ request('q') }}" class="form-input" placeholder="Reference, surname or email"></div>
    <div><label class="form-label" for="st">Status</label><select id="st" name="status" class="form-input"><option value="">Any</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="flex items-end gap-2"><div class="flex-1"><label class="form-label" for="pr">Programme</label><select id="pr" name="programme" class="form-input"><option value="">Any</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected((int) request('programme') === $p->id)>{{ $p->name }}</option>@endforeach</select></div><button class="btn-secondary">Filter</button></div>
</form>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Applicant</th><th>Reference</th><th>Programme</th><th>Received</th><th>Status</th></tr></thead><tbody>
    @forelse($applications as $a)
        <tr><td><a class="font-medium text-ink hover:underline" href="{{ route('registry.admissions.show', $a) }}">{{ $a->fullName() }}</a><span class="block text-xs">{{ $a->email }}</span></td><td class="font-mono text-xs">{{ $a->reference }}</td><td>{{ $a->programme?->name }}</td><td class="text-xs">{{ $a->created_at->format('j M Y') }}</td><td><x-status-badge :status="$a->status" /></td></tr>
    @empty
        <tr><td colspan="5" class="text-center text-ink-muted">No applications match.</td></tr>
    @endforelse
</tbody></table></div>
<div class="mt-4">{{ $applications->links() }}</div>
@endsection
