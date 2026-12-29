@extends('layouts.app')
@section('title', $title . ' · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Records" :title="$title" :subtitle="($department?->name ?? 'Institution-wide') . ' · ' . number_format($records->total()) . ' on record'" />
    @if($records->isEmpty())
        <x-empty :title="'No ' . strtolower($type) . ' in this scope yet'" icon="folder-open" />
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">{{ $title }}</caption>
                <thead><tr>
                    @if($type === 'students')<th scope="col">Student</th><th scope="col">Student number</th><th scope="col">Level</th><th scope="col">Email</th>
                    @elseif($type === 'lecturers')<th scope="col">Lecturer</th><th scope="col">Staff number</th><th scope="col">Email</th>
                    @else<th scope="col">Course</th><th scope="col">Level</th><th scope="col">Semester</th><th scope="col">Session</th><th scope="col">Lecturer</th>@endif
                </tr></thead>
                <tbody>
                @foreach($records as $record)
                    <tr>
                    @if($type === 'students')<td class="font-medium text-ink">{{ $record->user?->name }}</td><td class="font-mono text-xs">{{ $record->student_id }}</td><td>{{ $record->year }}00L</td><td>{{ $record->user?->email }}</td>
                    @elseif($type === 'lecturers')<td class="font-medium text-ink">{{ $record->user?->name }}</td><td class="font-mono text-xs">{{ $record->employee_id }}</td><td>{{ $record->user?->email }}</td>
                    @else<td><span class="font-mono text-xs text-ink-muted">{{ $record->code }}</span><span class="block text-ink">{{ $record->name }}</span></td><td>{{ $record->year }}00L</td><td>{{ $record->semester }}</td><td>{{ $record->academic_year ?? 'Current session' }}</td><td>{{ $record->lecturer?->user?->name ?? 'Unassigned' }}</td>@endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    @endif
</div>
@endsection
