@extends('layouts.app')
@section('title', 'Attendance · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Teaching" title="Quick attendance" subtitle="Mark a whole class for a date in one go. For sessions with a start time and corrections history, use class registers.">
        <a href="{{ route('lecturer.registers') }}" class="btn-secondary"><x-icon name="clipboard-list" class="h-4 w-4" /> Class registers</a>
    </x-page-header>

    <form method="GET" class="grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-end" aria-label="Choose class">
        <div><label for="course" class="form-label">Course</label><select id="course" name="course" class="form-input"><option value="">Choose a course…</option>@foreach($courses as $c)<option value="{{ $c->id }}" @selected(request('course') == $c->id)>{{ $c->code }} · {{ $c->name }}</option>@endforeach</select></div>
        <div><label for="date" class="form-label">Date</label><input id="date" type="date" name="date" value="{{ request('date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" class="form-input"></div>
        <button type="submit" class="btn-primary">Load class</button>
    </form>

    @if($selectedCourse)
        <section class="card" aria-labelledby="mark-h">
            <div class="card-header"><h2 id="mark-h" class="card-title">Mark attendance · {{ $selectedCourse->code }} · {{ \Illuminate\Support\Carbon::parse($selectedDate)->format('D j M Y') }}</h2><span class="text-xs text-ink-muted">{{ $enrolledStudents->count() }} students · everyone starts as present</span></div>
            @if($enrolledStudents->isEmpty())
                <div class="card-body"><x-empty title="No enrolled students" icon="users">Nobody is registered on this course for the current semester.</x-empty></div>
            @else
                <form method="POST" action="{{ route('lecturer.attendance.store') }}">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">
                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead><tr><th scope="col">Student</th><th scope="col">Status</th><th scope="col">Note</th></tr></thead>
                            <tbody>
                                @foreach($enrolledStudents as $student)
                                    @php($record = $existingAttendance->get($student->id))
                                    @php($current = $record?->status ?? 'present')
                                    <tr>
                                        <td><span class="font-medium text-ink">{{ $student->user?->name }}</span><span class="block font-mono text-xs text-ink-muted">{{ $student->student_id }}</span><input type="hidden" name="attendance[{{ $loop->index }}][student_id]" value="{{ $student->id }}"></td>
                                        <td>
                                            <fieldset class="grid min-w-[10.5rem] grid-cols-2 gap-1 sm:flex sm:flex-wrap"><legend class="sr-only">Status for {{ $student->user?->name }}</legend>
                                                @foreach(['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'excused' => 'Excused'] as $value => $label)
                                                    <label class="relative cursor-pointer"><input type="radio" class="peer sr-only" name="attendance[{{ $loop->parent->index }}][status]" value="{{ $value }}" @checked($current === $value)><span class="chip w-full justify-center sm:w-auto peer-checked:border-primary-600 peer-checked:bg-primary-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500">{{ $label }}</span></label>
                                                @endforeach
                                            </fieldset>
                                        </td>
                                        <td><label class="sr-only" for="rem-{{ $student->id }}">Note for {{ $student->user?->name }}</label><input id="rem-{{ $student->id }}" type="text" name="attendance[{{ $loop->index }}][remarks]" value="{{ $record?->remarks }}" class="form-input min-w-[10rem]" placeholder="Optional"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-4"><p class="text-xs text-ink-muted">Saving again for the same date updates the marks.</p><button type="submit" class="btn-primary shrink-0 whitespace-nowrap">Save attendance</button></div>
                </form>
            @endif
        </section>
    @endif

    <section aria-labelledby="hist-h">
        <h2 id="hist-h" class="section-title mb-3">Recently recorded</h2>
        @if($attendance->isEmpty())
            <x-empty title="No attendance recorded yet" icon="clipboard-check" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Student</th><th scope="col">Course</th><th scope="col">Status</th><th scope="col">Note</th></tr></thead>
                    <tbody>
                        @foreach($attendance as $record)
                            <tr><td class="whitespace-nowrap">{{ $record->date->format('j M Y') }}</td><td class="text-ink">{{ $record->student?->user?->name }}</td><td class="font-mono text-xs">{{ $record->course?->code }}</td><td><x-status-badge :status="$record->status" /></td><td class="text-ink-muted">{{ $record->remarks ?: '—' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $attendance->links() }}
        @endif
    </section>
</div>
@endsection
