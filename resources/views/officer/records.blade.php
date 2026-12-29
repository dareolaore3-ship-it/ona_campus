@extends('layouts.app')
@section('title', $title . ' · ' . institution_name())
@section('content')
<div class="animate-fade-in space-y-6">
    <div class="page-header mb-0">
        <div><h1 class="page-title">{{ $title }}</h1><p class="page-subtitle">{{ $department?->name ?? 'University-wide academic overview' }}</p></div>
        <span class="role-badge">{{ auth()->user()->role?->name }}</span>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead><tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                    @if($type === 'students')<th class="px-6 py-4">Student</th><th class="px-6 py-4">Student ID</th><th class="px-6 py-4">Level</th><th class="px-6 py-4">Email</th>
                    @elseif($type === 'lecturers')<th class="px-6 py-4">Lecturer</th><th class="px-6 py-4">Staff ID</th><th class="px-6 py-4">Email</th>
                    @else<th class="px-6 py-4">Course</th><th class="px-6 py-4">Level</th><th class="px-6 py-4">Semester</th><th class="px-6 py-4">Academic Session</th><th class="px-6 py-4">Lecturer</th>@endif
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($records as $record)
                    <tr class="text-sm text-slate-700">
                    @if($type === 'students')<td class="px-6 py-4 font-semibold">{{ $record->user?->name }}</td><td class="px-6 py-4">{{ $record->student_id }}</td><td class="px-6 py-4">{{ $record->year }}00 Level</td><td class="px-6 py-4">{{ $record->user?->email }}</td>
                    @elseif($type === 'lecturers')<td class="px-6 py-4 font-semibold">{{ $record->user?->name }}</td><td class="px-6 py-4">{{ $record->employee_id }}</td><td class="px-6 py-4">{{ $record->user?->email }}</td>
                    @else<td class="px-6 py-4"><span class="font-semibold">{{ $record->code }}</span><span class="block text-xs text-slate-500">{{ $record->name }}</span></td><td class="px-6 py-4">{{ $record->year }}00</td><td class="px-6 py-4">{{ $record->semester }}</td><td class="px-6 py-4">{{ $record->academic_year ?? 'Current session' }}</td><td class="px-6 py-4">{{ $record->lecturer?->user?->name ?? 'Unassigned' }}</td>@endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No {{ strtolower($type) }} have been assigned to this scope yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $records->links() }}</div>
    </div>
</div>
@endsection
