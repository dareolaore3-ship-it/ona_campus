@extends('layouts.app')
@section('title', ($course->code ? $course->code . ' · ' : '') . $course->name)
@php($breadcrumbs = ['Courses' => route('universityadmin.courses'), $course->code ?: $course->name => null])
@section('content')
<x-page-header :eyebrow="($course->department?->name ?? 'Course') . ' · Level ' . $course->year . ' · Semester ' . $course->semester" :title="trim($course->code . ' ' . $course->name)" :subtitle="$course->description">
    <a href="{{ route('universityadmin.courses.edit', $course) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" /> Edit details</a>
    @if($course->isArchived())
        <form method="POST" action="{{ route('universityadmin.courses.restore', $course) }}">@csrf<button class="btn-primary"><x-icon name="rotate-ccw" class="h-4 w-4" /> Restore</button></form>
    @else
        <form method="POST" action="{{ route('universityadmin.courses.archive', $course) }}" onsubmit="return confirm('Archive this course? It will no longer be offered for registration. History and results are kept.')">@csrf<button class="btn-ghost"><x-icon name="archive" class="h-4 w-4" /> Archive</button></form>
    @endif
</x-page-header>

@if($course->isArchived())<div class="alert-warning mb-6"><x-icon name="archive" class="h-5 w-5" /><span>Archived {{ $course->archived_at->format('j M Y') }}. Not offered for registration.</span></div>@endif

<div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
    <section class="card" aria-labelledby="enr-h">
        <div class="card-header">
            <h2 id="enr-h" class="card-title">Registration list & history</h2>
            <form method="GET" class="flex items-center gap-2"><label for="ay" class="sr-only">Session</label><select id="ay" name="academic_year" class="form-input !min-h-8 !py-1" onchange="this.form.submit()"><option value="">All sessions</option>@foreach($years as $y)<option value="{{ $y }}" @selected(request('academic_year') === $y)>{{ $y }}</option>@endforeach</select></form>
        </div>
        <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Student</th><th>Session</th><th>Term</th><th>Status</th><th>Since</th></tr></thead><tbody>
            @forelse($enrolments as $e)
                <tr><td><a class="font-medium text-ink hover:underline" href="{{ route('registry.students.show', $e->student) }}">{{ $e->student->user->name }}</a><span class="block text-xs text-ink-muted">{{ $e->student->student_id }}</span></td><td class="whitespace-nowrap">{{ $e->academic_year }}</td><td>{{ $e->semester }}</td><td><x-status-badge :status="$e->status" /></td><td class="text-xs">{{ $e->enrollment_date?->format('j M Y') }}</td></tr>
            @empty
                <tr><td colspan="5"><x-empty title="No registrations yet" icon="users" class="border-0" /></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="px-5 py-3">{{ $enrolments->links() }}</div>
    </section>

    <aside class="space-y-6">
        <section class="card card-body">
            <h2 class="card-title mb-3">At a glance</h2>
            <dl class="kv">
                <dt>Credit units</dt><dd>{{ $course->credits }}</dd>
                <dt>Classification</dt><dd>{{ $course->isCompulsory() ? 'Compulsory' : 'Elective' }} ({{ $course->type }})</dd>
                <dt>Lecturer</dt><dd>{{ $course->lecturer?->user?->name ?? 'Not allocated' }}</dd>
                <dt>Capacity</dt><dd>{{ $course->max_students ?: 'No limit' }}</dd>
                <dt>Programme</dt><dd>{{ $course->programme?->name ?? 'Department-wide' }}</dd>
            </dl>
            <a href="{{ route('universityadmin.courses.allocation') }}" class="link mt-4 inline-block text-sm">Change allocation</a>
        </section>
        <form method="POST" action="{{ route('universityadmin.courses.requirements', $course) }}" class="card card-body">
            @csrf @method('PUT')
            <h2 class="card-title">Requirements</h2>
            <p class="mb-3 text-xs text-ink-muted">Students must have a published pass in each prerequisite before they can register.</p>
            <label class="form-label" for="prog">Programme</label>
            <select id="prog" name="programme_id" class="form-input"><option value="">Department-wide</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected($course->programme_id === $p->id)>{{ $p->name }}</option>@endforeach</select>
            <fieldset class="mt-4"><legend class="form-label">Prerequisites</legend>
                <div class="max-h-64 space-y-1.5 overflow-y-auto rounded-md border border-line p-3">
                    @php($chosen = $course->prerequisiteCourses->pluck('id')->all())
                    @forelse($candidates as $c)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="prerequisites[]" value="{{ $c->id }}" class="form-check" @checked(in_array($c->id, $chosen, true))> <span class="font-medium">{{ $c->code }}</span> {{ $c->name }}</label>
                    @empty
                        <p class="text-sm text-ink-muted">No other courses.</p>
                    @endforelse
                </div>
            </fieldset>
            <button class="btn-primary mt-4">Save requirements</button>
        </form>
    </aside>
</div>
@endsection
