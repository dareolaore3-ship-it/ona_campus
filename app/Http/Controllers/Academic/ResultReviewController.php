<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Result;
use App\Models\ResultCorrection;
use App\Services\Academic\ResultWorkflowService;
use Illuminate\Http\Request;

class ResultReviewController extends Controller
{
    use ActsForInstitution;

    public function index(ResultWorkflowService $workflow)
    {
        $batches = $workflow->pendingBatches($this->institutionId());
        $courses = Course::whereIn('id', $batches->pluck('course_id'))->get()->keyBy('id');
        $corrections = ResultCorrection::with(['result.course', 'result.student.user', 'requester'])
            ->where('status', 'pending')
            ->whereHas('result.course', fn ($q) => $q->where('university_id', $this->institutionId()))
            ->latest()->get();

        return view('academics.results-review', compact('batches', 'courses', 'corrections'));
    }

    public function show(Request $request, Course $course)
    {
        [$year, $semester] = $this->period($request);
        $results = Result::with('student.user')->where('course_id', $course->id)->where('academic_year', $year)->where('semester', $semester)->orderBy('student_id')->get();

        return view('academics.results-batch', compact('course', 'results', 'year', 'semester'));
    }

    public function decide(Request $request, Course $course, ResultWorkflowService $workflow)
    {
        [$year, $semester] = $this->period($request);
        $data = $request->validate(['action' => 'required|in:approve,reject,publish', 'note' => 'required_if:action,reject|nullable|string|max:500']);
        $user = auth()->user();
        $count = match ($data['action']) {
            'approve' => $workflow->approve($user, $course, $year, $semester),
            'reject' => $workflow->reject($user, $course, $year, $semester, $data['note']),
            'publish' => $workflow->publish($user, $course, $year, $semester),
        };
        if ($count === 0) {
            return $this->error('No results were at the right stage for that action.');
        }

        return $this->success(match ($data['action']) {
            'approve' => "{$count} result(s) approved. Publish them when you are ready for students to see them.",
            'reject' => "{$count} result(s) returned to the lecturer.",
            'publish' => "{$count} result(s) published and students notified.",
        });
    }

    public function requestCorrection(Request $request, Result $result, ResultWorkflowService $workflow)
    {
        $this->assertInstitution($result->course?->university_id);
        $data = $request->validate(['ca_score' => 'nullable|numeric|min:0|max:100', 'exam_score' => 'nullable|numeric|min:0|max:100', 'reason' => 'required|string|min:10|max:1000']);
        $workflow->requestCorrection(auth()->user(), $result, $data['ca_score'] ?? null, $data['exam_score'] ?? null, $data['reason']);

        return $this->success('Correction requested. Another authorised officer must approve it.');
    }

    public function decideCorrection(Request $request, ResultCorrection $correction, ResultWorkflowService $workflow)
    {
        $this->assertInstitution($correction->result?->course?->university_id);
        $data = $request->validate(['decision' => 'required|in:approve,reject', 'note' => 'nullable|string|max:500']);
        $workflow->decideCorrection(auth()->user(), $correction, $data['decision'] === 'approve', $data['note'] ?? null);

        return $this->success($data['decision'] === 'approve' ? 'Correction applied and recorded in the audit log.' : 'Correction declined.');
    }

    private function period(Request $request): array
    {
        $data = $request->validate(['academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'], 'semester' => 'required|in:1,2,3']);

        return [$data['academic_year'], $data['semester']];
    }
}
