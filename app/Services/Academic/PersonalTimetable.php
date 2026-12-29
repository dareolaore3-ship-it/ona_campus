<?php

namespace App\Services\Academic;

use App\Models\Lecturer;
use App\Models\Student;
use App\Models\Timetable;
use Illuminate\Support\Collection;

/**
 * One person's view of the timetable for the institution's current session:
 * the weekly class grid (Monday to Saturday) and the examination list.
 *
 * Students see every course they are registered for, including carry-over and
 * cross-department electives; lecturers see the slots they teach.
 */
class PersonalTimetable
{
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function __construct(private readonly AcademicCalendar $calendar)
    {
    }

    /** @return array{year: string, grid: Collection, exams: Collection, classCount: int} */
    public function forStudent(Student $student): array
    {
        $year = $this->calendar->currentAcademicYear($student->university_id);
        $registered = $student->enrollments()->where('status', 'enrolled')->where('academic_year', $year)->get(['course_id', 'semester']);
        $pairs = $registered->map(fn ($e) => $e->course_id . '|' . $e->semester)->all();

        // Only slots for the term the student is registered in (a course may run in both semesters).
        return $this->build(
            Timetable::with(['course', 'lecturer.user'])
                ->whereIn('course_id', $registered->pluck('course_id'))
                ->whereHas('course', fn ($q) => $q->where('university_id', $student->university_id)),
            $year,
            fn ($entry) => in_array($entry->course_id . '|' . $entry->semester, $pairs, true)
        );
    }

    /** @return array{year: string, grid: Collection, exams: Collection, classCount: int} */
    public function forLecturer(Lecturer $lecturer): array
    {
        $year = $this->calendar->currentAcademicYear($lecturer->university_id);

        return $this->build(
            Timetable::with(['course', 'lecturer.user'])
                ->where('lecturer_id', $lecturer->id)
                ->whereHas('course', fn ($q) => $q->where('university_id', $lecturer->university_id)),
            $year
        );
    }

    private function build($query, string $year, ?callable $keep = null): array
    {
        $entries = $query->where('academic_year', $year)->orderBy('start_time')->get();
        if ($keep) {
            $entries = $entries->filter($keep)->values();
        }
        $classes = $entries->where('entry_type', '!=', 'exam');

        return [
            'year' => $year,
            'grid' => collect(self::DAYS)->mapWithKeys(fn ($d) => [$d => $classes->where('day', $d)->values()]),
            'exams' => $entries->where('entry_type', 'exam')->sortBy(fn ($e) => optional($e->exam_date)->format('Y-m-d') . $e->start_time)->values(),
            'classCount' => $classes->count(),
        ];
    }
}
