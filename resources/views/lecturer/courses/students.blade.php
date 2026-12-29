@extends('layouts.app')
@section('title', $course->code . ' students · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Teaching" :title="$course->code . ' · ' . $course->name" :subtitle="number_format($enrollments->total()) . ' registered ' . \Illuminate\Support\Str::plural('student', $enrollments->total()) . ' · ' . ($course->academic_year ?? 'current session') . ', semester ' . $course->semester">
        <a href="{{ route('lecturer.registers') }}" class="btn-primary"><x-icon name="clipboard-check" class="h-4 w-4" /> Take attendance</a>
        <a href="{{ route('lecturer.gradebook', $course) }}" class="btn-secondary"><x-icon name="notebook-pen" class="h-4 w-4" /> Gradebook</a>
        <a href="{{ route('lecturer.courses') }}" class="btn-ghost">My courses</a>
    </x-page-header>

    @if($enrollments->isEmpty())
        <x-empty title="No students are currently enrolled in this course." icon="users">Students appear once their course registration is approved.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Registered students</caption>
                <thead><tr><th scope="col">Student</th><th scope="col">Student number</th><th scope="col">Level</th><th scope="col">Registered</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach($enrollments as $enrollment)
                        @php($s = $enrollment->student)
                        <tr>
                            <td class="font-medium text-ink">{{ $s?->user?->name }}</td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $s?->student_id }}</td>
                            <td>{{ $s?->year ? $s->year . '00L' : '—' }}</td>
                            <td class="whitespace-nowrap">{{ $enrollment->enrollment_date?->format('j M Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if($s)<a href="{{ route('lecturer.students.performance', $s) }}" class="btn-ghost btn-sm">Performance</a>
                                <a href="{{ route('lecturer.messages', ['with' => $s->user_id]) }}" class="btn-ghost btn-sm">Message</a>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $enrollments->links() }}
    @endif
</div>
@endsection
