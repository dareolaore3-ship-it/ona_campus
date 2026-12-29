<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Programme;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseAdminController extends Controller
{
    use ActsForInstitution;

    public function show(Course $course, Request $request)
    {
        $course->load(['department', 'programme', 'lecturer.user', 'prerequisiteCourses']);
        $enrolments = Enrollment::with('student.user')->where('course_id', $course->id)
            ->when($request->filled('academic_year'), fn ($q) => $q->where('academic_year', $request->academic_year))
            ->orderByDesc('academic_year')->orderBy('status')->paginate(50)->withQueryString();

        return view('academics.course-show', [
            'course' => $course,
            'enrolments' => $enrolments,
            'candidates' => Course::whereKeyNot($course->id)->notArchived()->orderBy('code')->get(['id', 'code', 'name']),
            'programmes' => Programme::orderBy('name')->get(['id', 'name', 'code']),
            'years' => Enrollment::where('course_id', $course->id)->distinct()->orderByDesc('academic_year')->pluck('academic_year'),
        ]);
    }

    public function updatePrerequisites(Request $request, Course $course)
    {
        $data = $request->validate([
            'prerequisites' => 'array',
            'prerequisites.*' => ['integer', Rule::exists('courses', 'id')->where('university_id', $this->institutionId()), Rule::notIn([$course->id])],
            'programme_id' => ['nullable', Rule::exists('programmes', 'id')->where('university_id', $this->institutionId())],
        ]);
        $ids = array_map('intval', $data['prerequisites'] ?? []);
        foreach ($ids as $id) {
            if ($this->dependsOn($id, $course->id)) {
                return back()->withErrors(['prerequisites' => 'That would create a circular prerequisite chain.']);
            }
        }
        $old = $course->prerequisiteCourses()->pluck('courses.id')->all();
        $course->prerequisiteCourses()->sync($ids);
        $course->update(['programme_id' => $data['programme_id'] ?? null, 'prerequisites' => Course::whereIn('id', $ids)->pluck('code')->all()]);
        $this->logActivity('courses.prerequisites_updated', "Prerequisites updated for {$course->code}", Course::class, $course->id, ['prerequisites' => $old], ['prerequisites' => $ids]);

        return $this->success('Course requirements saved.');
    }

    public function archive(Course $course)
    {
        $course->update(['archived_at' => now(), 'status' => 'inactive']);
        $this->logActivity('courses.archived', "Course {$course->code} archived", Course::class, $course->id);

        return $this->success("{$course->code} archived. Its history and results are kept; it can no longer be registered.");
    }

    public function restore(Course $course)
    {
        $course->update(['archived_at' => null, 'status' => 'active']);
        $this->logActivity('courses.restored', "Course {$course->code} restored", Course::class, $course->id);

        return $this->success("{$course->code} restored.");
    }

    /** Does $courseId (transitively) require $target? */
    private function dependsOn(int $courseId, int $target, int $depth = 0): bool
    {
        if ($courseId === $target) {
            return true;
        }
        if ($depth > 20) {
            return true;
        }
        $next = \Illuminate\Support\Facades\DB::table('course_prerequisites')->where('course_id', $courseId)->pluck('prerequisite_id');
        foreach ($next as $id) {
            if ($this->dependsOn((int) $id, $target, $depth + 1)) {
                return true;
            }
        }

        return false;
    }
}
