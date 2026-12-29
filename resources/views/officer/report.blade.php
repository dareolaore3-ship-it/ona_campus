@extends('layouts.app')
@section('title', 'Faculty report · ' . institution_name())
@section('content')
<div class="space-y-6">
<x-page-header eyebrow="Faculty officer" title="Faculty report" :subtitle="$scopeLabel . ' · session ' . $year">
    <a href="{{ route('faculty.officer.reports', ['academic_year' => $year, 'format' => 'csv']) }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" /> Download CSV</a>
</x-page-header>
@if($rows->isEmpty())
    <x-empty title="No departments in your faculty" icon="building-2">Ask your institution administrator to assign your account to a faculty and its departments to the faculty.</x-empty>
@else
<div class="table-wrap"><table class="data-table"><caption class="sr-only">Departments in the faculty</caption><thead><tr><th scope="col">Department</th><th scope="col" class="num">Students</th><th scope="col" class="num">Lecturers</th><th scope="col" class="num">Courses</th><th scope="col" class="num">Unallocated</th><th scope="col" class="num">Registrations</th><th scope="col" class="num">In review</th><th scope="col" class="num">Published</th><th scope="col" class="num">Avg. score</th></tr></thead><tbody>
@foreach($rows as $r)
    <tr><td class="font-medium text-ink">{{ $r['department']->name }}</td><td class="num">{{ $r['students'] }}</td><td class="num">{{ $r['lecturers'] }}</td><td class="num">{{ $r['courses'] }}</td><td class="num">{{ $r['unallocated'] }}</td><td class="num">{{ $r['registrations'] }}</td><td class="num">{{ $r['awaiting_review'] }}</td><td class="num">{{ $r['published'] }}</td><td class="num">{{ $r['published'] ? $r['average_score'] : '—' }}</td></tr>
@endforeach
</tbody></table></div>
@endif
</div>
@endsection
