<?php

namespace App\Services\Academic;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Result;
use App\Models\ResultCorrection;
use App\Models\User;
use App\Services\Notifications\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Result life cycle: draft -> submitted -> approved -> published.
 * A rejected submission returns to draft. Published results change only
 * through an approved correction, and every change is written to the audit log.
 */
class ResultWorkflowService
{
    public function __construct(
        private readonly GradingService $grading,
        private readonly Notifier $notifier,
    ) {
    }

    /**
     * Save CA/exam scores for a course gradebook.
     *
     * @param array<int|string, array{ca?: mixed, exam?: mixed}> $rows keyed by student id
     */
    public function saveScores(Lecturer $lecturer, Course $course, string $academicYear, string $semester, array $rows): int
    {
        $this->assertTeaches($lecturer, $course);
        $scale = $this->grading->defaultScale($course->university_id);
        if (! $scale) {
            throw ValidationException::withMessages(['scores' => 'Your institution has not configured a grading scale yet. Ask an administrator to set one up under Academics → Grading.']);
        }

        $enrolled = Enrollment::where('course_id', $course->id)->where('academic_year', $academicYear)->where('semester', $semester)
            ->where('status', 'enrolled')->pluck('student_id')->map(fn ($id) => (int) $id)->all();

        $saved = 0;
        DB::transaction(function () use ($rows, $enrolled, $scale, $course, $lecturer, $academicYear, $semester, &$saved) {
            foreach ($rows as $studentId => $row) {
                $studentId = (int) $studentId;
                $ca = isset($row['ca']) && $row['ca'] !== '' ? (float) $row['ca'] : null;
                $exam = isset($row['exam']) && $row['exam'] !== '' ? (float) $row['exam'] : null;
                if ($ca === null && $exam === null) {
                    continue;
                }
                if (! in_array($studentId, $enrolled, true)) {
                    throw ValidationException::withMessages(['scores' => 'One of the students is not registered for this course in this term.']);
                }
                $total = $this->grading->total($scale, $ca, $exam, "scores.{$studentId}");
                $result = Result::firstOrNew(['student_id' => $studentId, 'course_id' => $course->id, 'semester' => $semester, 'academic_year' => $academicYear]);
                if ($result->exists && ! in_array($result->approval_stage, ['draft', 'rejected'], true)) {
                    throw ValidationException::withMessages(['scores' => 'Some results are already submitted or published and are locked. Request a correction instead.']);
                }
                $band = $scale->gradeFor($total);
                $result->fill([
                    'lecturer_id' => $lecturer->id,
                    'ca_score' => $ca,
                    'exam_score' => $exam,
                    'total_score' => $total,
                    'grade' => $band['grade'] ?? null,
                    'grade_points' => $band['points'] ?? 0,
                    'grading_scale_id' => $scale->id,
                    'credit_hours' => (int) $course->credits,
                    'status' => 'draft',
                    'approval_stage' => 'draft',
                ])->save();
                $saved++;
            }
        });

        return $saved;
    }

    public function submit(Lecturer $lecturer, Course $course, string $academicYear, string $semester): int
    {
        $this->assertTeaches($lecturer, $course);
        $count = $this->termResults($course, $academicYear, $semester)->whereIn('approval_stage', ['draft', 'rejected'])
            ->update(['approval_stage' => 'submitted', 'submitted_at' => now(), 'review_note' => null]);
        if ($count) {
            ActivityLog::log('results.submitted', "Submitted {$count} result(s) for {$course->code} {$academicYear} S{$semester}", ['entity_type' => Course::class, 'entity_id' => $course->id]);
        }

        return $count;
    }

    /**
     * Review chain: submitted -> [HOD: hod_approved] -> [faculty officer: faculty_approved]
     * -> institution: approved -> published. The bracketed steps apply only when the
     * institution switched them on; otherwise the chain is the original submitted -> approved.
     */
    public function stageBefore(string $step, Course $course): string
    {
        $institution = $course->university;
        $hod = (bool) $institution?->setting('results_require_hod_review');
        $faculty = (bool) $institution?->setting('results_require_faculty_review');

        return match ($step) {
            'hod' => 'submitted',
            'faculty' => $hod ? 'hod_approved' : 'submitted',
            default => $faculty ? 'faculty_approved' : ($hod ? 'hod_approved' : 'submitted'),
        };
    }

    /** Departmental sign-off by the course's HOD. */
    public function hodApprove(User $hod, Course $course, string $academicYear, string $semester): int
    {
        if (! $course->university?->setting('results_require_hod_review')) {
            return 0;
        }
        $count = $this->termResults($course, $academicYear, $semester)->where('approval_stage', 'submitted')
            ->update(['approval_stage' => 'hod_approved', 'hod_approved_by' => $hod->id, 'hod_approved_at' => now()]);
        if ($count) {
            ActivityLog::log('results.hod_approved', "HOD approved {$count} result(s) for {$course->code} {$academicYear} S{$semester}", ['entity_type' => Course::class, 'entity_id' => $course->id, 'severity' => 'warning']);
        }

        return $count;
    }

    /** Faculty-level sign-off by the faculty officer. */
    public function facultyApprove(User $officer, Course $course, string $academicYear, string $semester): int
    {
        if (! $course->university?->setting('results_require_faculty_review')) {
            return 0;
        }
        $count = $this->termResults($course, $academicYear, $semester)->where('approval_stage', $this->stageBefore('faculty', $course))
            ->update(['approval_stage' => 'faculty_approved', 'faculty_approved_by' => $officer->id, 'faculty_approved_at' => now()]);
        if ($count) {
            ActivityLog::log('results.faculty_approved', "Faculty officer approved {$count} result(s) for {$course->code} {$academicYear} S{$semester}", ['entity_type' => Course::class, 'entity_id' => $course->id, 'severity' => 'warning']);
        }

        return $count;
    }

    /** An officer returns results at THEIR stage to the lecturer. */
    public function officerReturn(User $officer, string $step, Course $course, string $academicYear, string $semester, string $note): int
    {
        $stage = $this->stageBefore($step, $course);
        $count = $this->termResults($course, $academicYear, $semester)->where('approval_stage', $stage)->where('status', 'draft')
            ->update(['approval_stage' => 'rejected', 'review_note' => $note]);
        if ($count) {
            ActivityLog::log('results.returned', "Returned {$count} result(s) for {$course->code} at {$step} review: {$note}", ['entity_type' => Course::class, 'entity_id' => $course->id]);
            if ($course->lecturer?->user_id) {
                $this->notifier->send($course->lecturer->user_id, 'results', 'Results returned for review',
                    "{$course->code} results were returned: {$note}", ['type' => 'warning', 'url' => route('lecturer.gradebook', $course)]);
            }
        }

        return $count;
    }

    public function approve(User $reviewer, Course $course, string $academicYear, string $semester): int
    {
        $count = $this->termResults($course, $academicYear, $semester)->where('approval_stage', $this->stageBefore('institution', $course))
            ->update(['approval_stage' => 'approved', 'approved_by' => $reviewer->id, 'approved_at' => now()]);
        ActivityLog::log('results.approved', "Approved {$count} result(s) for {$course->code} {$academicYear} S{$semester}", ['entity_type' => Course::class, 'entity_id' => $course->id, 'severity' => 'warning']);

        return $count;
    }

    public function reject(User $reviewer, Course $course, string $academicYear, string $semester, string $note): int
    {
        $count = $this->termResults($course, $academicYear, $semester)->whereIn('approval_stage', ['submitted', 'hod_approved', 'faculty_approved', 'approved'])->where('status', 'draft')
            ->update(['approval_stage' => 'rejected', 'review_note' => $note]);
        ActivityLog::log('results.returned', "Returned {$count} result(s) for {$course->code}: {$note}", ['entity_type' => Course::class, 'entity_id' => $course->id]);
        if ($count && $course->lecturer?->user_id) {
            $this->notifier->send($course->lecturer->user_id, 'results', 'Results returned for review',
                "{$course->code} results were returned: {$note}", ['type' => 'warning', 'url' => route('lecturer.gradebook', $course)]);
        }

        return $count;
    }

    public function publish(User $publisher, Course $course, string $academicYear, string $semester): int
    {
        $results = $this->termResults($course, $academicYear, $semester)->where('approval_stage', 'approved')->get();
        DB::transaction(function () use ($results, $publisher) {
            foreach ($results as $result) {
                $result->update(['status' => 'published', 'approval_stage' => 'published', 'published_at' => now(), 'published_by' => $publisher->id]);
            }
        });
        foreach ($results as $result) {
            $this->notifier->send($result->student->user_id, 'results', 'Results published',
                "Your result for {$course->code} {$course->name} is now available.",
                ['type' => 'success', 'url' => route('student.results'), 'dedupe_key' => "result-published:{$result->id}"]);
        }
        ActivityLog::log('results.published', "Published {$results->count()} result(s) for {$course->code} {$academicYear} S{$semester}", ['entity_type' => Course::class, 'entity_id' => $course->id, 'severity' => 'warning']);

        return $results->count();
    }

    public function requestCorrection(User $by, Result $result, ?float $ca, ?float $exam, string $reason): ResultCorrection
    {
        if ($result->status !== 'published') {
            throw ValidationException::withMessages(['reason' => 'Only published results go through corrections. Draft results can be edited directly.']);
        }
        if ($result->corrections()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['reason' => 'A correction for this result is already awaiting a decision.']);
        }
        $scale = $result->gradingScale ?? $this->grading->scaleForCourse($result->course_id);
        if ($scale) {
            $this->grading->total($scale, $ca, $exam, 'ca');
        }
        $correction = $result->corrections()->create([
            'requested_by' => $by->id,
            'old_values' => $result->only(['ca_score', 'exam_score', 'total_score', 'grade', 'grade_points']),
            'new_values' => ['ca_score' => $ca, 'exam_score' => $exam],
            'reason' => $reason,
            'status' => 'pending',
        ]);
        ActivityLog::log('results.correction_requested', "Correction requested for result #{$result->id}: {$reason}", ['entity_type' => Result::class, 'entity_id' => $result->id, 'severity' => 'warning']);

        return $correction;
    }

    public function decideCorrection(User $by, ResultCorrection $correction, bool $approve, ?string $note = null): void
    {
        if ($correction->status !== 'pending') {
            throw ValidationException::withMessages(['decision' => 'This correction has already been decided.']);
        }
        if ($correction->requested_by === $by->id) {
            throw ValidationException::withMessages(['decision' => 'A correction must be approved by someone other than the person who requested it.']);
        }

        DB::transaction(function () use ($by, $correction, $approve, $note) {
            $correction->update(['status' => $approve ? 'approved' : 'rejected', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
            if (! $approve) {
                return;
            }
            $result = $correction->result;
            $scale = $result->gradingScale ?? $this->grading->scaleForCourse($result->course_id);
            $ca = $correction->new_values['ca_score'];
            $exam = $correction->new_values['exam_score'];
            $total = $scale ? $this->grading->total($scale, $ca, $exam) : round(($ca ?? 0) + ($exam ?? 0), 2);
            $band = $scale?->gradeFor((float) $total);
            $before = $result->only(['ca_score', 'exam_score', 'total_score', 'grade', 'grade_points']);
            $result->update(['ca_score' => $ca, 'exam_score' => $exam, 'total_score' => $total, 'grade' => $band['grade'] ?? $result->grade, 'grade_points' => $band['points'] ?? $result->grade_points]);
            ActivityLog::log('results.corrected', "Result #{$result->id} corrected (correction #{$correction->id})", [
                'entity_type' => Result::class, 'entity_id' => $result->id, 'severity' => 'critical',
                'old_values' => $before, 'new_values' => $result->only(['ca_score', 'exam_score', 'total_score', 'grade', 'grade_points']),
            ]);
            $this->notifier->send($result->student->user_id, 'results', 'A result was corrected',
                "Your result for {$result->course->code} was corrected after review.",
                ['type' => 'info', 'url' => route('student.results'), 'dedupe_key' => "result-corrected:{$correction->id}"]);
        });
    }

    private function termResults(Course $course, string $academicYear, string $semester)
    {
        return Result::where('course_id', $course->id)->where('academic_year', $academicYear)->where('semester', $semester);
    }

    private function assertTeaches(Lecturer $lecturer, Course $course): void
    {
        if ($course->lecturer_id !== $lecturer->id || $course->university_id !== $lecturer->university_id) {
            abort(403, 'You can only manage results for courses allocated to you.');
        }
    }

    /** @return Collection<int, object{course: Course, academic_year: string, semester: string, stage: string, count: int}> */
    public function pendingBatches(int $institutionId, ?array $departmentIds = null, ?array $stages = null): Collection
    {
        return Result::query()
            ->when($departmentIds !== null, fn ($q) => $q->whereIn('courses.department_id', $departmentIds ?: [0]))
            ->when($stages !== null, fn ($q) => $q->whereIn('results.approval_stage', $stages))
            ->join('courses', 'courses.id', '=', 'results.course_id')
            ->where('courses.university_id', $institutionId)
            ->whereIn('results.approval_stage', ['submitted', 'hod_approved', 'faculty_approved', 'approved'])
            ->groupBy('results.course_id', 'results.academic_year', 'results.semester', 'results.approval_stage')
            ->selectRaw('results.course_id, results.academic_year, results.semester, results.approval_stage, count(*) as total')
            ->get();
    }
}
