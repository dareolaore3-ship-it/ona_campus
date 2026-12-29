<?php

namespace App\Services\Academic;

use App\Models\Timetable;

/**
 * Detects timetable clashes inside ONE institution (the previous check compared
 * venues across every institution on the platform).
 *
 * A clash is any overlapping slot on the same day (classes) or the same date
 * (examinations) that shares a course, a lecturer, a venue, or a student cohort
 * (same department, level and semester).
 */
class TimetableConflictService
{
    /** @return array<int, string> human-readable conflicts */
    public function conflicts(int $institutionId, array $entry, ?int $ignoreId = null): array
    {
        $type = $entry['entry_type'] ?? 'class';
        $q = Timetable::query()
            ->whereHas('course', fn ($c) => $c->withoutGlobalScope('institution')->where('university_id', $institutionId))
            ->where('academic_year', $entry['academic_year'])
            ->where('entry_type', $type)
            ->where('start_time', '<', $entry['end_time'])
            ->where('end_time', '>', $entry['start_time']);
        $type === 'exam' ? $q->whereDate('exam_date', $entry['exam_date']) : $q->where('day', $entry['day']);
        if ($ignoreId) {
            $q->whereKeyNot($ignoreId);
        }

        $messages = [];
        foreach ($q->with('course')->get() as $other) {
            $slot = substr($other->start_time, 0, 5) . '–' . substr($other->end_time, 0, 5);
            $label = trim(($other->course?->code ?? '') . ' ' . ($other->course?->name ?? ''));
            if ((int) $other->course_id === (int) $entry['course_id']) {
                $messages[] = "{$label} is already scheduled at {$slot}.";
            }
            if ($entry['lecturer_id'] && (int) $other->lecturer_id === (int) $entry['lecturer_id']) {
                $messages[] = "The lecturer already teaches {$label} at {$slot}.";
            }
            if (mb_strtolower(trim($other->venue)) === mb_strtolower(trim($entry['venue']))) {
                $messages[] = "{$entry['venue']} is already booked for {$label} at {$slot}.";
            }
            if ((int) $other->department_id === (int) $entry['department_id'] && (string) $other->year === (string) $entry['year'] && (string) $other->semester === (string) $entry['semester'] && (int) $other->course_id !== (int) $entry['course_id']) {
                $messages[] = "Students in this level already have {$label} at {$slot}.";
            }
        }

        return array_values(array_unique($messages));
    }
}
