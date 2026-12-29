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

    public function __construct(private readonly \App\Services\Academic\TimetableEntryService $entries)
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
        return $this->entries->validate($request, $this->institutionId());
    }

    private function guardConflicts(array $data, ?int $ignoreId = null): void
    {
        $this->entries->guard($this->institutionId(), $data, $ignoreId);
    }

    private function announce(Timetable $entry, string $what): void
    {
        $this->entries->announce($entry, $what);
    }
}
