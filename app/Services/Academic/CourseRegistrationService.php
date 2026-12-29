<?php

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Result;
use App\Models\Student;
use App\Models\User;
use App\Services\Notifications\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Course registration rules shared by the student portal and staff tools.
 * Every rule is enforced on the server; the interface only explains them.
 */
class CourseRegistrationService
{
    public function __construct(
        private readonly AcademicCalendar $calendar,
        private readonly GradingService $grading,
        private readonly Notifier $notifier,
    ) {
    }

    /**
     * Courses the student may register this term: their department's courses
     * for their level, courses attached to their programme (any department,
     * e.g. general studies), and carry-overs they previously failed.
     */
    public function availableQuery(Student $student, string $academicYear)
    {
        $carryOvers = $this->carryOverCourseIds($student);

        return Course::where('university_id', $student->university_id)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->where('semester', $student->semester)
            ->where(fn ($q) => $q->whereNull('academic_year')->orWhere('academic_year', $academicYear))
            ->where(function ($q) use ($student, $carryOvers) {
                $q->where(fn ($own) => $own->where('department_id', $student->department_id)->where('year', $student->year)
                        ->where(fn ($p) => $p->whereNull('programme_id')->when($student->programme_id, fn ($p) => $p->orWhere('programme_id', $student->programme_id))))
                    ->when($student->programme_id, fn ($q) => $q->orWhere(fn ($prog) => $prog->where('programme_id', $student->programme_id)->where('year', $student->year)))
                    ->orWhereIn('id', $carryOvers);
            });
    }

    public function eligible(Student $student, Course $course, string $academicYear): bool
    {
        return $this->availableQuery($student, $academicYear)->whereKey($course->id)->exists();
    }

    /** @return array<int, int> courses with a published failing result and no later pass */
    public function carryOverCourseIds(Student $student): array
    {
        $passPoint = $this->grading->defaultScale($student->university_id)?->pass_point ?? 1.0;
        $published = Result::where('student_id', $student->id)->where('status', 'published')->get(['course_id', 'grade_points']);
        $passed = $published->where('grade_points', '>=', $passPoint)->pluck('course_id')->all();

        return $published->where('grade_points', '<', $passPoint)->pluck('course_id')->reject(fn ($id) => in_array($id, $passed))->unique()->map(fn ($i) => (int) $i)->values()->all();
    }

    /** Prerequisites the student has not yet passed (published, passing grade). */
    public function missingPrerequisites(Student $student, Course $course): Collection
    {
        $prereqs = $course->prerequisiteCourses()->get();
        if ($prereqs->isEmpty()) {
            return collect();
        }
        $passPoint = $this->grading->defaultScale($student->university_id)?->pass_point ?? 1.0;
        $passed = Result::where('student_id', $student->id)
            ->whereIn('course_id', $prereqs->pluck('id'))
            ->where('status', 'published')
            ->where('grade_points', '>=', $passPoint)
            ->pluck('course_id')
            ->all();

        return $prereqs->reject(fn ($c) => in_array($c->id, $passed, true))->values();
    }

    /** Credit units the student is registered (or pending) for in a term. */
    public function registeredUnits(Student $student, string $academicYear, string $semester): int
    {
        return (int) Enrollment::where('enrollments.student_id', $student->id)
            ->where('enrollments.academic_year', $academicYear)
            ->where('enrollments.semester', $semester)
            ->whereIn('enrollments.status', ['enrolled', 'pending'])
            ->join('courses', 'courses.id', '=', 'enrollments.course_id')
            ->sum('courses.credits');
    }

    /**
     * Problems that block registration, beyond the eligibility rules already
     * checked by the caller (institution, department, level, term, status).
     *
     * @return array<int, string>
     */
    public function blockers(Student $student, Course $course, string $academicYear, string $semester): array
    {
        $problems = [];
        if ($course->isArchived()) {
            $problems[] = 'This course has been archived.';
        }
        if (! $this->calendar->registrationOpen($student->university_id)) {
            $problems[] = 'Course registration is closed for the current term.';
        }
        $missing = $this->missingPrerequisites($student, $course);
        if ($missing->isNotEmpty()) {
            $problems[] = 'Prerequisite not yet passed: ' . $missing->map(fn ($c) => trim(($c->code ? $c->code . ' ' : '') . $c->name))->join(', ') . '.';
        }
        $institution = $student->university;
        $max = (int) ($institution?->setting('max_credits_per_term') ?? 30);
        if ($max > 0 && $this->registeredUnits($student, $academicYear, $semester) + (int) $course->credits > $max) {
            $problems[] = "Registering this course would exceed the maximum of {$max} credit units for the term.";
        }

        return $problems;
    }

    public function requiresApproval(Student $student): bool
    {
        return (bool) $student->university?->setting('registration_requires_approval');
    }

    public function approve(Enrollment $enrollment, User $by): void
    {
        DB::transaction(function () use ($enrollment, $by) {
            $enrollment->update(['status' => 'enrolled', 'approved_by' => $by->id, 'approved_at' => now(), 'decision_note' => null]);
            $enrollment->student()->increment('total_credits', (int) $enrollment->course->credits);
        });
        $this->notifier->send($enrollment->student->user_id, 'registration', 'Course registration approved',
            "Your registration for {$enrollment->course->code} {$enrollment->course->name} was approved.",
            ['type' => 'success', 'url' => route('student.courses'), 'dedupe_key' => "reg-approved:{$enrollment->id}"]);
    }

    /** Departmental sign-off by the course's HOD; the registry still gives the final approval. */
    public function hodApprove(Enrollment $enrollment, User $hod): void
    {
        $enrollment->update(['hod_approved_by' => $hod->id, 'hod_approved_at' => now()]);
        $this->notifier->send($enrollment->student->user_id, 'registration', 'Head of department approved your registration',
            "{$enrollment->course->code} {$enrollment->course->name} was approved by your head of department and now waits for the registry.",
            ['type' => 'info', 'url' => route('student.courses'), 'dedupe_key' => "reg-hod-approved:{$enrollment->id}"]);
    }

    public function awaitingHod(Enrollment $enrollment): bool
    {
        return (bool) $enrollment->course?->university?->setting('registration_requires_hod_approval') && $enrollment->hod_approved_at === null;
    }

    public function reject(Enrollment $enrollment, User $by, string $note): void
    {
        $enrollment->update(['status' => 'dropped', 'approved_by' => $by->id, 'approved_at' => now(), 'decision_note' => $note]);
        $this->notifier->send($enrollment->student->user_id, 'registration', 'Course registration not approved',
            "Your registration for {$enrollment->course->code} {$enrollment->course->name} was not approved: {$note}",
            ['type' => 'warning', 'url' => route('student.courses'), 'dedupe_key' => "reg-rejected:{$enrollment->id}:" . now()->timestamp]);
    }
}
