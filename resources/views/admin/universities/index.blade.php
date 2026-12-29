@extends('layouts.app')
@section('title', 'Institutions · ' . brand_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Platform" title="Institutions" :subtitle="number_format($universities->total()) . ' ' . \Illuminate\Support\Str::plural('institution', $universities->total()) . ' on ' . brand_name()">
        <a href="{{ route('superadmin.universities.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add institution</a>
    </x-page-header>

    <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end" role="search" aria-label="Filter institutions">
        <div class="flex-1"><label for="search" class="form-label">Search</label><input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Name, code or email" class="form-input"></div>
        <div class="sm:w-44"><label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-input">
                <option value="">Any status</option>
                @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="flex gap-2"><button type="submit" class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if(request()->hasAny(['search', 'status']))<a href="{{ route('superadmin.universities') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($universities->isEmpty())
        <div class="card"><div class="card-body"><x-empty :title="request()->hasAny(['search', 'status']) ? 'No institutions match these filters' : 'No institutions yet'" icon="landmark">@unless(request()->hasAny(['search', 'status']))<a class="link" href="{{ route('superadmin.universities.create') }}">Add the first institution</a>.@endunless</x-empty></div></div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Institutions</caption>
                <thead><tr><th scope="col">Institution</th><th scope="col">Code</th><th scope="col">Location</th><th scope="col">Administrator</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach($universities as $uni)
                        <tr>
                            <td><a href="{{ route('superadmin.universities.edit', $uni) }}" class="font-medium text-ink hover:underline">{{ $uni->name }}</a>@if($uni->email)<span class="block text-xs text-ink-muted">{{ $uni->email }}</span>@endif</td>
                            <td class="whitespace-nowrap">{{ $uni->code }}</td>
                            <td>{{ collect([$uni->city, $uni->country])->filter()->join(', ') ?: '—' }}</td>
                            <td>{{ $uni->admin?->name ?? 'Not assigned' }}</td>
                            <td><x-status-badge :status="$uni->status ?? 'active'" /></td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('superadmin.universities.setup', $uni) }}" class="btn-ghost btn-sm">Academic setup<span class="sr-only"> for {{ $uni->name }}</span></a>
                                <a href="{{ route('superadmin.universities.edit', $uni) }}" class="btn-ghost btn-sm">Edit<span class="sr-only"> {{ $uni->name }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $universities->links() }}
    @endif
</div>
@endsection
