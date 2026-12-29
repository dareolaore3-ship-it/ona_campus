@extends('layouts.app')
@section('title', 'Activity Logs · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Activity Logs</h1><p class="page-subtitle">System activity and audit trail</p></div>
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Action</th><th>Description</th><th>User</th><th>Severity</th><th>Time</th></tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td><span class="badge-{{ $log->getSeverityColor() }} text-[10px]">{{ $log->action }}</span></td>
                            <td class="text-sm text-secondary-700">{{ $log->description ?? 'N/A' }}</td>
                            <td class="text-sm">{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="badge-{{ $log->getSeverityColor() }}">{{ $log->severity }}</span></td>
                            <td class="text-xs text-secondary-400">{{ $log->getTimeAgo() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-8 text-secondary-400">No activity logs found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
