<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Result;
use App\Services\Academic\AcademicCalendar;
use App\Services\Academic\GradingService;
use App\Services\Academic\ResultWorkflowService;
use Illuminate\Http\Request;

class LecturerGradebookController extends Controller
{
    private function lecturer()
    {
        $lecturer = auth()->user()->lecturer;
        abort_unless($lecturer, 403, 'Lecturer profile not found.');

        return $lecturer;
    }

    private function ownCourse(Course $course): Course
    {
        abort_unless($course->lecturer_id === $this->lecturer()->id, 403, 'This course is not allocated to you.');

        return $course;
    }

    private function period(Request $request, Course $course): array
    {
        $calendar = app(AcademicCalendar::class);
        $year = $request->input('academic_year', $course->academic_year ?? $calendar->currentAcademicYear($course->university_id));
        $semester = $request->input('semester', $course->semester ?? $calendar->currentSemester($course->university_id));
        abort_unless(preg_match('/^\d{4}-\d{4}$/', $year) && in_array($semester, ['1', '2', '3'], true), 422);

        return [$year, $semester];
    }

    public function show(Request $request, Course $course, GradingService $grading)
    {
        $this->ownCourse($course);
        [$year, $semester] = $this->period($request, $course);
        $enrolments = Enrollment::with('student.user')->where('course_id', $course->id)->where('academic_year', $year)->where('semester', $semester)->where('status', 'enrolled')->get()->sortBy('student.student_id');
        $results = Result::where('course_id', $course->id)->where('academic_year', $year)->where('semester', $semester)->get()->keyBy('student_id');

        return view('lecturer.gradebook', [
            'course' => $course,
            'enrolments' => $enrolments,
            'results' => $results,
            'scale' => $grading->defaultScale($course->university_id),
            'year' => $year,
            'semester' => $semester,
            'requiresApproval' => (bool) $course->university?->setting('results_require_approval'),
        ]);
    }

    public function save(Request $request, Course $course, ResultWorkflowService $workflow)
    {
        $this->ownCourse($course);
        [$year, $semester] = $this->period($request, $course);
        $data = $request->validate(['scores' => 'required|array', 'scores.*.ca' => 'nullable|numeric', 'scores.*.exam' => 'nullable|numeric']);
        $saved = $workflow->saveScores($this->lecturer(), $course, $year, $semester, $data['scores']);

        return redirect()->route('lecturer.gradebook', [$course, 'academic_year' => $year, 'semester' => $semester])->with('success', "{$saved} score(s) saved as draft.");
    }

    public function submit(Request $request, Course $course, ResultWorkflowService $workflow)
    {
        $this->ownCourse($course);
        [$year, $semester] = $this->period($request, $course);
        $count = $workflow->submit($this->lecturer(), $course, $year, $semester);

        return redirect()->route('lecturer.gradebook', [$course, 'academic_year' => $year, 'semester' => $semester])
            ->with($count ? 'success' : 'error', $count ? "{$count} result(s) submitted for review." : 'There were no draft results to submit.');
    }

    public function requestCorrection(Request $request, Result $result, ResultWorkflowService $workflow)
    {
        // A result whose course is outside the lecturer's institution resolves to no course: not found.
        abort_unless($result->course, 404);
        $this->ownCourse($result->course);
        $data = $request->validate(['ca_score' => 'nullable|numeric|min:0|max:100', 'exam_score' => 'nullable|numeric|min:0|max:100', 'reason' => 'required|string|min:10|max:1000']);
        $workflow->requestCorrection(auth()->user(), $result, $data['ca_score'] ?? null, $data['exam_score'] ?? null, $data['reason']);

        return back()->with('success', 'Correction request sent to your institution for approval.');
    }
}
