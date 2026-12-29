@php($e = $entry ?? null)
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" x-data="{ type: '{{ old('entry_type', $e->entry_type ?? 'class') }}' }">
    <div class="sm:col-span-2 lg:col-span-3">
        <span class="form-label">Entry type</span>
        <div class="inline-flex rounded-md border border-line bg-paper p-1" role="radiogroup">
            <label class="cursor-pointer rounded px-3 py-1.5 text-sm font-medium" :class="type === 'class' ? 'bg-white text-ink shadow-sm' : 'text-ink-muted'"><input type="radio" name="entry_type" value="class" class="sr-only" x-model="type"> Weekly class</label>
            <label class="cursor-pointer rounded px-3 py-1.5 text-sm font-medium" :class="type === 'exam' ? 'bg-white text-ink shadow-sm' : 'text-ink-muted'"><input type="radio" name="entry_type" value="exam" class="sr-only" x-model="type"> Examination</label>
        </div>
    </div>
    <div class="lg:col-span-2">
        <label class="form-label" for="course_id">Course</label>
        <select id="course_id" name="course_id" class="form-input" required>
            <option value="">Select a course</option>
            @foreach($courses as $course)<option value="{{ $course->id }}" @selected(old('course_id', $e->course_id ?? null) == $course->id)>{{ $course->code }} · {{ $course->name }} (Level {{ $course->year }}, Sem {{ $course->semester }})</option>@endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="academic_year">Session</label>
        <input id="academic_year" name="academic_year" class="form-input" value="{{ old('academic_year', $e->academic_year ?? ($year ?? '')) }}" placeholder="2026-2027" required pattern="\d{4}-\d{4}">
    </div>
    <div x-show="type === 'class'">
        <label class="form-label" for="day">Day</label>
        <select id="day" name="day" class="form-input" :disabled="type !== 'class'">@foreach($days as $day)<option @selected(old('day', $e->day ?? 'Monday') === $day)>{{ $day }}</option>@endforeach</select>
    </div>
    <div x-show="type === 'exam'" x-cloak>
        <label class="form-label" for="exam_date">Exam date</label>
        <input id="exam_date" type="date" name="exam_date" class="form-input" value="{{ old('exam_date', optional($e?->exam_date)->toDateString()) }}" :disabled="type !== 'exam'">
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div><label class="form-label" for="start_time">Starts</label><input id="start_time" type="time" name="start_time" class="form-input" value="{{ old('start_time', $e ? substr($e->start_time, 0, 5) : '') }}" required></div>
        <div><label class="form-label" for="end_time">Ends</label><input id="end_time" type="time" name="end_time" class="form-input" value="{{ old('end_time', $e ? substr($e->end_time, 0, 5) : '') }}" required></div>
    </div>
    <div>
        <label class="form-label" for="venue_id">Venue</label>
        @if($venues->isNotEmpty())
            <select id="venue_id" name="venue_id" class="form-input">
                <option value="">Type a venue instead…</option>
                @foreach($venues as $venue)<option value="{{ $venue->id }}" @selected(old('venue_id', $e->venue_id ?? null) == $venue->id)>{{ $venue->name }}{{ $venue->capacity ? ' · ' . $venue->capacity . ' seats' : '' }}</option>@endforeach
            </select>
            <input name="venue" class="form-input mt-2" value="{{ old('venue', ($e && ! $e->venue_id) ? $e->venue : '') }}" placeholder="Or enter another venue" aria-label="Other venue">
        @else
            <input id="venue_id" name="venue" class="form-input" value="{{ old('venue', $e->venue ?? '') }}" placeholder="e.g. Lecture Theatre 2" required>
            <p class="form-help">Add named venues under Structure &amp; sessions to pick from a list.</p>
        @endif
    </div>
    <div>
        <label class="form-label" for="lecturer_id">Lecturer</label>
        <select id="lecturer_id" name="lecturer_id" class="form-input">
            <option value="">Course's assigned lecturer</option>
            @foreach($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected(old('lecturer_id', $e->lecturer_id ?? null) == $lecturer->id)>{{ $lecturer->user?->name }}</option>@endforeach
        </select>
    </div>
</div>
