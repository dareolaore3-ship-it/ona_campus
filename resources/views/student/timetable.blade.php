@extends('layouts.app')
@section('title', 'Timetable · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Class Timetable</h1><p class="page-subtitle">Your weekly schedule for {{ $academicYear }} · Semester {{ auth()->user()->student->semester }}</p></div>
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        @foreach($schedule as $day => $classes)
            <div class="card">
                <div class="px-4 py-3 border-b border-secondary-100 bg-secondary-50">
                    <h3 class="font-semibold text-secondary-800 text-sm">{{ $day }}</h3>
                </div>
                <div class="p-3 space-y-2">
                    @forelse($classes as $class)
                        <div class="p-2.5 rounded-lg bg-primary-50 border border-primary-100">
                            <p class="text-xs font-medium text-primary-700">{{ $class->course->code }} · {{ $class->course->name }}</p>
                            <p class="text-[10px] text-primary-500 mt-0.5">{{ substr($class->start_time, 0, 5) }} - {{ substr($class->end_time, 0, 5) }}</p>
                            <p class="text-[10px] text-secondary-400">{{ $class->lecturer?->user?->name ?? 'Lecturer to be announced' }} · {{ $class->venue ?: 'Venue to be announced' }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-secondary-400 text-center py-4">No timetable classes are available for this day.</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
    @if($schedule->flatten()->isEmpty())
        <div class="card mt-4 p-6"><x-campus-empty-state title="No timetable published" description="Your timetable will appear here when classes are published for your current enrolled courses." icon="calendar" /></div>
    @endif
</div>
@endsection
