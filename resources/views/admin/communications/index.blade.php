@extends('layouts.app')
@section('title', 'Parent Communications · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Parent Communications</h1><p class="page-subtitle">Connected parents and their children</p></div>
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Parent</th><th>Relationship</th><th>Children</th><th>Contact</th></tr></thead>
                <tbody>
                    @forelse($parents as $parent)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $parent->user->getAvatarUrl() }}" alt="" class="w-8 h-8 rounded-full object-cover">
                                    <div><p class="text-sm font-medium text-secondary-800">{{ $parent->user->name }}</p><p class="text-xs text-secondary-400">{{ $parent->user->email }}</p></div>
                                </div>
                            </td>
                            <td class="text-sm capitalize">{{ $parent->relationship }}</td>
                            <td class="text-sm">{{ $parent->students->count() }}</td>
                            <td class="text-sm">{{ $parent->user->phone ?? 'N/A' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-8 text-secondary-400">No parents found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $parents->links() }}</div>
    </div>
</div>
@endsection
