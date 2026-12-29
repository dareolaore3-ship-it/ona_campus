@extends('layouts.app')

@section('title', 'Users Management · ' . institution_name())

@section('content')
<div class="animate-fade-in">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="page-title">Users Management</h1>
            <p class="page-subtitle">Manage all system users</p>
        </div>
    </div>

    <div class="card">
        <div class="p-4 border-b border-secondary-100">
            <form method="GET" class="flex flex-wrap items-center gap-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search users..." class="form-input flex-1 min-w-[200px]">
                <select name="role" class="form-input w-auto">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}" {{ request('role') == $role->slug ? 'selected' : '' }}>{{ $role->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-primary btn-sm">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $user->getAvatarUrl() }}" alt="" class="w-8 h-8 rounded-full object-cover">
                                    <div>
                                        <p class="text-sm font-medium text-secondary-800">{{ $user->name }}</p>
                                        <p class="text-xs text-secondary-400">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge-secondary text-[10px]">{{ $user->role?->name ?? 'N/A' }}</span></td>
                            <td>
                                <span class="badge-{{ $user->is_active ? 'success' : 'danger' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="text-xs">{{ $user->created_at->format('M d, Y') }}</td>
                            <td>
                                <form method="POST" action="{{ route('superadmin.users.toggle-status', $user) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs {{ $user->is_active ? 'text-danger-600 hover:text-danger-700' : 'text-success-600 hover:text-success-700' }}">
                                        {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-8 text-secondary-400">No users found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $users->links() }}</div>
    </div>
</div>
@endsection
