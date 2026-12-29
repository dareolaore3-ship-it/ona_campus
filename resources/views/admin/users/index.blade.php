@extends('layouts.app')
@section('title', 'Users · ' . brand_name())
@php $filtered = collect(request()->only(['search', 'role', 'status']))->filter()->isNotEmpty(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Platform" title="Users" :subtitle="number_format($users->total()) . ' ' . \Illuminate\Support\Str::plural('account', $users->total()) . ($filtered ? ' match these filters' : ' across all institutions')" />

    <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_.8fr_auto] lg:items-end" role="search" aria-label="Filter users">
        <div><label for="search" class="form-label">Search</label><input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Name, email or phone" class="form-input"></div>
        <div><label for="role" class="form-label">Role</label><select id="role" name="role" class="form-input"><option value="">All roles</option>@foreach($roles as $role)<option value="{{ $role->slug }}" @selected(request('role') == $role->slug)>{{ $role->name }}</option>@endforeach</select></div>
        <div><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-input"><option value="">Any</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Deactivated</option></select></div>
        <div class="flex gap-2"><button type="submit" class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if($filtered)<a href="{{ route('superadmin.users') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($users->isEmpty())
        <x-empty :title="$filtered ? 'No users match these filters' : 'No users yet'" icon="users" />
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Users</caption>
                <thead><tr><th scope="col">User</th><th scope="col">Role</th><th scope="col">Institution</th><th scope="col">Status</th><th scope="col">Joined</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td><span class="font-medium text-ink">{{ $user->name }}</span><span class="block text-xs text-ink-muted">{{ $user->email }}</span></td>
                            <td><span class="role-badge">{{ $user->role?->name ?? 'No role' }}</span></td>
                            <td class="max-w-[16rem] truncate">{{ $user->university?->name ?? '—' }}</td>
                            <td>@if($user->is_active)<span class="badge-success">Active</span>@else<span class="badge-danger">Deactivated</span>@endif</td>
                            <td class="whitespace-nowrap">{{ $user->created_at->format('j M Y') }}</td>
                            <td class="text-right">
                                @unless($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('superadmin.users.toggle-status', $user) }}">
                                        @csrf
                                        <button type="submit" class="btn-sm {{ $user->is_active ? 'btn-ghost text-danger-700' : 'btn-secondary' }}" aria-label="{{ ($user->is_active ? 'Deactivate ' : 'Activate ') . $user->name }}">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    @endif
</div>
@endsection
