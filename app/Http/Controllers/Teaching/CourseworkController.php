<?php

namespace App\Http\Controllers\Teaching;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Services\Notifications\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Course materials and assignments.
 * Lecturers manage coursework only for courses assigned to them; students see
 * coursework only for courses they are registered on.
 */
class CourseworkController extends Controller
{
    public function __construct(private readonly Notifier $notifier)
    {
    }

    /* ---------------- Lecturer ---------------- */

    public function lecturerCourse(Request $request, Course $course)
    {
        $this->assertTeaches($request, $course);

        return view('teaching.lecturer-course', [
            'course' => $course,
            'materials' => CourseMaterial::where('course_id', $course->id)->latest()->get(),
            'assignments' => Assignment::where('course_id', $course->id)->withCount('submissions')->orderByDesc('due_at')->get(),
            'enrolled' => Enrollment::where('course_id', $course->id)->where('status', 'enrolled')->count(),
        ]);
    }

    public function storeMaterial(Request $request, Course $course)
    {
        $this->assertTeaches($request, $course);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'link_url' => 'nullable|url:https,http|max:500',
            'file' => 'nullable|file|max:20480|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,png,jpg,jpeg',
        ]);
        if (empty($data['link_url']) && ! $request->hasFile('file') && empty($data['description'])) {
            throw ValidationException::withMessages(['file' => 'Attach a file, add a link, or write a description.']);
        }
        $file = $request->file('file');
        $material = CourseMaterial::create([
            'university_id' => $course->university_id, 'course_id' => $course->id, 'uploaded_by' => $request->user()->id,
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'link_url' => $data['link_url'] ?? null,
            'file_path' => $file?->store("coursework/{$course->university_id}/materials", 'local'),
            'original_name' => $file ? mb_substr($file->getClientOriginalName(), 0, 255) : null,
        ]);
        $this->notifyStudents($course, "New material in {$course->code}", $material->title, route('student.coursework', $course), "material:{$material->id}");

        return back()->with('success', 'Material shared with registered students.');
    }

    public function destroyMaterial(Request $request, CourseMaterial $material)
    {
        $this->assertTeaches($request, $material?->course);
        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }
        $material->delete();

        return back()->with('success', 'Material removed.');
    }

    public function storeAssignment(Request $request, Course $course)
    {
        $this->assertTeaches($request, $course);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'instructions' => 'required|string|max:10000',
            'due_at' => 'required|date|after:now',
            'max_score' => 'required|integer|min:1|max:1000',
        ]);
        $assignment = Assignment::create($data + ['university_id' => $course->university_id, 'course_id' => $course->id, 'created_by' => $request->user()->id]);
        ActivityLog::log('coursework.assignment_created', "Assignment \"{$assignment->title}\" set for {$course->code}", ['entity_type' => Assignment::class, 'entity_id' => $assignment->id]);
        $this->notifyStudents($course, "New assignment in {$course->code}", "{$assignment->title}, due {$assignment->due_at->format('j M Y H:i')}", route('student.coursework', $course), "assignment:{$assignment->id}");

        return back()->with('success', 'Assignment set. Registered students have been notified.');
    }

    public function submissions(Request $request, Assignment $assignment)
    {
        $this->assertTeaches($request, $assignment->course);
        $roster = Enrollment::with('student.user')->where('course_id', $assignment->course_id)->where('status', 'enrolled')->get()->pluck('student')->filter();
        $subs = AssignmentSubmission::where('assignment_id', $assignment->id)->get()->keyBy('student_id');

        return view('teaching.submissions', compact('assignment', 'roster', 'subs'));
    }

    public function grade(Request $request, AssignmentSubmission $submission)
    {
        $assignment = $submission->assignment;
        $this->assertTeaches($request, $assignment?->course);
        $data = $request->validate([
            'score' => 'required|numeric|min:0|max:' . $assignment->max_score,
            'feedback' => 'nullable|string|max:5000',
        ]);
        $submission->update($data + ['graded_by' => $request->user()->id, 'graded_at' => now()]);
        $this->notifier->send($submission->student->user_id, 'coursework', "{$assignment->course->code}: assignment marked", "{$assignment->title}: {$data['score']}/{$assignment->max_score}", ['url' => route('student.coursework', $assignment->course_id)]);

        return back()->with('success', 'Score saved and the student notified.');
    }

    public function downloadSubmission(Request $request, AssignmentSubmission $submission)
    {
        $user = $request->user();
        $ownsIt = $user->student && $submission->student_id === $user->student->id;
        if (! $ownsIt) {
            $this->assertTeaches($request, $submission->assignment?->course);
        }
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, $submission->original_name);
    }

    /* ---------------- Student ---------------- */

    public function studentIndex(Request $request)
    {
        $student = $request->user()->student;
        abort_unless($student, 403);
        $courseIds = Enrollment::where('student_id', $student->id)->where('status', 'enrolled')->pluck('course_id');
        $assignments = Assignment::with('course')->whereIn('course_id', $courseIds)->orderBy('due_at')->get();
        $mine = AssignmentSubmission::where('student_id', $student->id)->whereIn('assignment_id', $assignments->pluck('id'))->get()->keyBy('assignment_id');

        return view('teaching.student-index', [
            'courses' => Course::whereIn('id', $courseIds)->withCount('materials')->orderBy('code')->get(),
            'assignments' => $assignments,
            'mine' => $mine,
        ]);
    }

    public function studentCourse(Request $request, Course $course)
    {
        $student = $this->assertRegistered($request, $course);
        $assignments = Assignment::where('course_id', $course->id)->orderBy('due_at')->get();

        return view('teaching.student-course', [
            'course' => $course->load('lecturer.user'),
            'materials' => CourseMaterial::where('course_id', $course->id)->latest()->get(),
            'assignments' => $assignments,
            'mine' => AssignmentSubmission::where('student_id', $student->id)->whereIn('assignment_id', $assignments->pluck('id'))->get()->keyBy('assignment_id'),
        ]);
    }

    public function submit(Request $request, Assignment $assignment)
    {
        $student = $this->assertRegistered($request, $assignment->course);
        $data = $request->validate([
            'body' => 'nullable|string|max:20000|required_without:file',
            'file' => 'nullable|file|max:20480|mimes:pdf,doc,docx,txt,zip,png,jpg,jpeg|required_without:body',
        ]);
        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->first();
        if ($existing?->graded_at) {
            throw ValidationException::withMessages(['body' => 'This assignment has been marked and can no longer be changed.']);
        }
        $file = $request->file('file');
        $path = $file?->store("coursework/{$assignment->university_id}/submissions/{$assignment->id}", 'local');
        if ($path && $existing?->file_path) {
            Storage::disk('local')->delete($existing->file_path);
        }
        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            array_filter([
                'body' => $data['body'] ?? null,
                'file_path' => $path, 'original_name' => $file ? mb_substr($file->getClientOriginalName(), 0, 255) : null,
            ], fn ($v) => $v !== null) + ['submitted_at' => now(), 'is_late' => $assignment->due_at->isPast()]
        );

        return back()->with('success', $assignment->due_at->isPast() ? 'Submitted after the deadline; it is marked as late.' : 'Submission received.');
    }

    public function downloadMaterial(Request $request, CourseMaterial $material)
    {
        $user = $request->user();
        if ($user->student) {
            $this->assertRegistered($request, $material->course);
        } else {
            $this->assertTeaches($request, $material?->course);
        }
        abort_unless($material->file_path && Storage::disk('local')->exists($material->file_path), 404);

        return Storage::disk('local')->download($material->file_path, $material->original_name);
    }

    /* ---------------- Guards ---------------- */

    private function assertTeaches(Request $request, ?Course $course): void
    {
        $lecturer = $request->user()->lecturer;
        abort_unless($course && $lecturer && (int) $course->lecturer_id === (int) $lecturer->id && (int) $course->university_id === (int) $request->user()->university_id, 404);
    }

    private function assertRegistered(Request $request, ?Course $course): \App\Models\Student
    {
        $student = $request->user()->student;
        abort_unless($course && $student && Enrollment::where('course_id', $course->id)->where('student_id', $student->id)->where('status', 'enrolled')->exists(), 404);

        return $student;
    }

    private function notifyStudents(Course $course, string $title, string $message, string $url, string $key): void
    {
        $userIds = Enrollment::where('course_id', $course->id)->where('status', 'enrolled')
            ->join('students', 'students.id', '=', 'enrollments.student_id')->pluck('students.user_id');
        $this->notifier->sendMany($userIds, 'coursework', $title, $message, ['url' => $url, 'dedupe_key' => $key]);
    }
}
