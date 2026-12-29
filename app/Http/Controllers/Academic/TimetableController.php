<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Timetable;
use App\Models\Venue;
use App\Services\Academic\AcademicCalendar;
use App\Services\Academic\TimetableConflictService;
use App\Services\Notifications\Notifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Institution timetable: weekly class slots and examination sittings.
 *
 * Every write is scoped to the administrator's institution, validated, checked
 * for course / lecturer / venue / student-cohort clashes, audited, and
 * announced to the people it affects (the lecturer and registered students).
 */
class TimetableController extends Controller
{
    use ActsForInstitution;

    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function __construct(private readonly TimetableConflictService $conflicts, private readonly Notifier $notifier)
    {
    }

    public function index(Request $request, AcademicCalendar $calendar)
    {
        $id = $this->institutionId();
        $year = $request->input('academic_year', $calendar->currentAcademicYear($id));
        $filters = $request->only(['department_id', 'year', 'semester']);

        $base = Timetable::with(['course', 'lecturer.user', 'department', 'venueModel'])
            ->whereHas('course', fn ($q) => $q->where('university_id', $id))
            ->where('academic_year', $year)
            ->when($filters['department_id'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->where('year', $v))
            ->when($filters['semester'] ?? null, fn ($q, $v) => $q->where('semester', $v));

        $classes = (clone $base)->where('entry_type', 'class')->orderBy('start_time')->get();
        $exams = (clone $base)->where('entry_type', 'exam')->orderBy('exam_date')->orderBy('start_time')->get();

        return view('admin.timetable.index', [
            'year' => $year,
            'filters' => $filters,
            'days' => self::DAYS,
            'grid' => collect(self::DAYS)->mapWithKeys(fn ($d) => [$d => $classes->where('day', $d)->values()]),
            'classCount' => $classes->count(),
            'exams' => $exams,
            'courses' => Course::where('university_id', $id)->where('status', 'active')->orderBy('code')->get(),
            'lecturers' => Lecturer::with('user')->where('university_id', $id)->get()->sortBy(fn ($l) => $l->user?->name)->values(),
            'venues' => Venue::orderBy('name')->get(),
            'departments' => Department::where('university_id', $id)->orderBy('name')->get(),
        ]);
    }

    public function edit(Timetable $timetable)
    {
        $this->assertOwned($timetable);
        $id = $this->institutionId();

        return view('admin.timetable.edit', [
            'entry' => $timetable->load('course'),
            'days' => self::DAYS,
            'courses' => Course::where('university_id', $id)->orderBy('code')->get(),
            'lecturers' => Lecturer::with('user')->where('university_id', $id)->get()->sortBy(fn ($l) => $l->user?->name)->values(),
            'venues' => Venue::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->guardConflicts($data);
        $entry = Timetable::create($data);
        ActivityLog::log('timetable.created', "Timetable entry #{$entry->id} created for {$entry->course->code}", ['entity_type' => Timetable::class, 'entity_id' => $entry->id]);
        $this->announce($entry, 'added');

        return redirect()->route('universityadmin.timetable', ['academic_year' => $entry->academic_year])->with('success', 'Timetable entry created. The lecturer and registered students have been notified.');
    }

    public function update(Request $request, Timetable $timetable)
    {
        $this->assertOwned($timetable);
        $data = $this->validated($request);
        $this->guardConflicts($data, $timetable->id);
        $before = $timetable->only(['day', 'exam_date', 'start_time', 'end_time', 'venue', 'lecturer_id']);
        $timetable->update($data);
        ActivityLog::log('timetable.updated', "Timetable entry #{$timetable->id} changed", ['entity_type' => Timetable::class, 'entity_id' => $timetable->id, 'old_values' => $before, 'new_values' => $timetable->only(array_keys($before))]);
        $this->announce($timetable->fresh(['course']), 'changed');

        return redirect()->route('universityadmin.timetable', ['academic_year' => $timetable->academic_year])->with('success', 'Timetable entry updated. Affected users have been notified.');
    }

    public function destroy(Timetable $timetable)
    {
        $this->assertOwned($timetable);
        $this->announce($timetable, 'cancelled');
        ActivityLog::log('timetable.deleted', "Timetable entry #{$timetable->id} for {$timetable->course?->code} removed", ['entity_type' => Timetable::class, 'entity_id' => $timetable->id, 'severity' => 'warning']);
        $timetable->delete();

        return back()->with('success', 'Timetable entry removed. Affected users have been notified.');
    }

    private function assertOwned(Timetable $timetable): void
    {
        abort_unless($timetable->course && (int) $timetable->course->university_id === $this->institutionId(), 404);
    }

    private function validated(Request $request): array
    {
        $id = $this->institutionId();
        // Another institution's course is "not found", never a hint that it exists.
        if ($request->filled('course_id') && \Illuminate\Support\Facades\DB::table('courses')->where('id', $request->integer('course_id'))->where('university_id', '!=', $id)->exists()) {
            abort(404);
        }
        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('university_id', $id)],
            'entry_type' => ['nullable', Rule::in(['class', 'exam'])],
            'day' => ['required_unless:entry_type,exam', 'nullable', Rule::in(self::DAYS)],
            'exam_date' => ['required_if:entry_type,exam', 'nullable', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'venue_id' => ['nullable', 'integer', Rule::exists('venues', 'id')->where('university_id', $id)],
            'venue' => ['required_without:venue_id', 'nullable', 'string', 'max:255'],
            'lecturer_id' => ['nullable', 'integer', Rule::exists('lecturers', 'id')->where('university_id', $id)],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
        ]);
        $data['entry_type'] = $data['entry_type'] ?? 'class';
        $course = Course::where('university_id', $id)->findOrFail($data['course_id']);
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

    private function guardConflicts(array $data, ?int $ignoreId = null): void
    {
        $found = $this->conflicts->conflicts($this->institutionId(), $data, $ignoreId);
        if ($found) {
            throw ValidationException::withMessages(['timetable' => array_merge(['This slot clashes with the existing timetable.'], $found)]);
        }
    }

    /** Notify the lecturer and the students registered for the course. */
    private function announce(Timetable $entry, string $what): void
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
