@extends('layouts.app')
@section('title', 'Reports · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">System Reports</h1><p class="page-subtitle">Analytics and statistics</p></div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card p-6">
            <h3 class="font-semibold mb-4">University Statistics</h3>
            @foreach($universityStats as $stat)
                <div class="flex items-center justify-between p-3 rounded-lg bg-secondary-50 mb-2">
                    <span class="text-sm text-secondary-700">{{ $stat->name }}</span>
                    <div class="flex gap-4 text-xs text-secondary-500">
                        <span>{{ $stat->students_count }} students</span>
                        <span>{{ $stat->lecturers_count }} lecturers</span>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="card p-6">
            <h3 class="font-semibold mb-4">Monthly Registrations</h3>
            <div class="h-64"><canvas id="registrationChart"></canvas></div>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const data = @json($monthlyRegistrations);
    window.initBarChart('registrationChart', data.map(d => d.month), data.map(d => d.count), 'Registrations');
});
</script>
@endpush
@endsection
