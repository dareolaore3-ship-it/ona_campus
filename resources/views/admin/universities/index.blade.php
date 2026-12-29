@extends('layouts.app')

@section('title', 'Universities · ' . institution_name())

@section('content')
<div class="animate-fade-in">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="page-title">Universities</h1>
            <p class="page-subtitle">Manage registered universities</p>
        </div>
        <a href="{{ route('superadmin.universities.create') }}" class="btn-primary btn-sm self-start">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add University
        </a>
    </div>

    <div class="card">
        <div class="p-4 border-b border-secondary-100">
            <form method="GET" class="flex flex-wrap items-center gap-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search universities..." class="form-input flex-1 min-w-[200px]">
                <select name="status" class="form-input w-auto">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
                <button type="submit" class="btn-primary btn-sm">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Code</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($universities as $uni)
                        <tr>
                            <td>
                                <p class="font-medium text-secondary-800">{{ $uni->name }}</p>
                                <p class="text-xs text-secondary-400">{{ $uni->email }}</p>
                            </td>
                            <td class="text-sm">{{ $uni->code }}</td>
                            <td class="text-sm">{{ $uni->city ?? 'N/A' }}, {{ $uni->country ?? 'N/A' }}</td>
                            <td><span class="badge-{{ $uni->getStatusColor() }}">{{ $uni->getStatusLabel() }}</span></td>
                            <td>
                                <a href="{{ route('superadmin.universities.edit', $uni) }}" class="text-primary-600 hover:text-primary-700 text-sm mr-3">Edit</a>
                                <form method="POST" action="{{ route('superadmin.universities.destroy', $uni) }}" class="inline" onsubmit="return confirm('Are you sure?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-danger-600 hover:text-danger-700 text-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-8 text-secondary-400">No universities found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $universities->links() }}</div>
    </div>
</div>
@endsection
