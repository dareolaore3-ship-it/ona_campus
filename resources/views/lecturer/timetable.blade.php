@extends('layouts.app')
@section('title', 'Timetable · ' . institution_name())
@section('content')
<div class="animate-fade-in"><div class="page-header"><h1 class="page-title">My Timetable</h1><p class="page-subtitle">Assigned classes for the current academic session</p></div>
<div class="card overflow-x-auto"><table class="data-table"><thead><tr><th>Day</th><th>Course</th><th>Class/Level</th><th>Time</th><th>Venue</th><th>Students</th></tr></thead><tbody>
@forelse($schedule as $item)<tr><td>{{ $item['day'] }}</td><td>{{ $item['code'] }} · {{ $item['course'] }}</td><td>Level {{ $item['year'] }}</td><td>{{ $item['time'] }}</td><td>{{ $item['venue'] }}</td><td>{{ $item['students'] }}</td></tr>
@empty<tr><td colspan="6" class="text-center py-8 text-secondary-400">No timetable has been assigned to you yet.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
