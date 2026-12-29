<?php

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Timetable;
use App\Models\Venue;
use App\Services\Notifications\Notifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validation, clash checks and notifications for timetable entries, shared by the
 * institution timetable and the department officer's departmental timetable.
 */
class TimetableEntryService
{
    public function __construct(private readonly TimetableConflictService $conflicts, private readonly Notifier $notifier)
    {
    }

    /** Validate a timetable entry for the institution (optionally only courses in the given departments). */
    public function validate(Request $request, int $id, ?array $departmentIds = null): array
    {
        // Another institution's course is "not found", never a hint that it exists.
        if ($request->filled('course_id') && \Illuminate\Support\Facades\DB::table('courses')->where('id', $request->integer('course_id'))->where('university_id', '!=', $id)->exists()) {
            abort(404);
        }
        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('university_id', $id)],
            'entry_type' => ['nullable', Rule::in(['class', 'exam'])],
            'day' => ['required_unless:entry_type,exam', 'nullable', Rule::in(\App\Http\Controllers\Academic\TimetableController::DAYS)],
            'exam_date' => ['required_if:entry_type,exam', 'nullable', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'venue_id' => ['nullable', 'integer', Rule::exists('venues', 'id')->where('university_id', $id)],
            'venue' => ['required_without:venue_id', 'nullable', 'string', 'max:255'],
            'lecturer_id' => ['nullable', 'integer', Rule::exists('lecturers', 'id')->where('university_id', $id)],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
        ]);
        $data['entry_type'] = $data['entry_type'] ?? 'class';
        $course = Course::withoutGlobalScope('institution')->where('university_id', $id)->findOrFail($data['course_id']);
        if ($departmentIds !== null && ! in_array((int) $course->department_id, $departmentIds, true)) {
            abort(403, 'This course is outside your department.');
        }
        if ($course->academic_year !== null && $course->academic_year !== $data['academic_year']) {
            throw ValidationException::withMessages(['academic_year' => 'The timetable session must match the course session (' . $course->academic_year . ').']);
        }
        if ($data['entry_type'] === 'exam') {
            $data['day'] = \Illuminate\Support\Carbon::parse($data['exam_date'])->format('l');
        } else {
            $data['exam_date'] = null;
        }
        if (! empty($data['venue_id'])) {
            $data['venue'] = Venue::whereKey($data['venue_id'])->value('name');
        }
        $data['venue'] = trim((string) $data['venue']);
        $data['lecturer_id'] = $data['lecturer_id'] ?? $course->lecturer_id;

        return $data + ['department_id' => $course->department_id, 'year' => $course->year, 'semester' => $course->semester];
    }

    public function guard(int $institutionId, array $data, ?int $ignoreId = null): void
    {
        $found = $this->conflicts->conflicts($institutionId, $data, $ignoreId);
        if ($found) {
            throw ValidationException::withMessages(['timetable' => array_merge(['This slot clashes with the existing timetable.'], $found)]);
        }
    }

    /** Notify the lecturer and the students registered for the course. */
    public function announce(Timetable $entry, string $what): void
    {
        $course = $entry->course;
        if (! $course) {
            return;
        }
        $when = $entry->entry_type === 'exam'
            ? 'exam on ' . optional($entry->exam_date)->format('D j M Y')
            : 'class on ' . $entry->day . 's';
        $slot = substr((string) $entry->start_time, 0, 5) . '–' . substr((string) $entry->end_time, 0, 5);
        $title = match ($what) {
            'added' => "New {$course->code} timetable slot",
            'changed' => "{$course->code} timetable changed",
            default => "{$course->code} timetable slot cancelled",
        };
        $message = "{$course->code} {$course->name}: {$when}, {$slot}, {$entry->venue}" . ($what === 'cancelled' ? ' has been removed.' : '.');

        $studentUserIds = Enrollment::where('course_id', $course->id)->whereIn('status', ['enrolled', 'pending'])
            ->where('academic_year', $entry->academic_year)
            ->join('students', 'students.id', '=', 'enrollments.student_id')->pluck('students.user_id');
        $stamp = now()->format('YmdHis');
        $this->notifier->sendMany($studentUserIds->filter()->unique(), 'timetable', $title, $message, [
            'url' => route('student.timetable'),
            'dedupe_key' => "timetable:{$entry->id}:{$what}:{$stamp}",
        ]);
        if ($lecturerUserId = Lecturer::whereKey($entry->lecturer_id)->value('user_id')) {
            $this->notifier->send($lecturerUserId, 'timetable', $title, $message, [
                'url' => route('lecturer.timetable'),
                'dedupe_key' => "timetable:{$entry->id}:{$what}:{$stamp}",
            ]);
        }
    }
}
