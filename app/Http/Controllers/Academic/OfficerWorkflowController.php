<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enquiry;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Programme;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Venue;
use App\Services\Academic\AcademicCalendar;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\CourseRegistrationService;
use App\Services\Academic\GpaCalculator;
use App\Services\Academic\OfficerScope;
use App\Services\Academic\ResultWorkflowService;
use App\Services\Academic\TimetableEntryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Workflows for the head of department (HOD), faculty officer and department officer.
 * Every action is checked server-side against OfficerScope: their department or faculty
 * inside their own institution (other institution: 404; outside their scope: 403).
 */
class OfficerWorkflowController extends Controller
{
    public function __construct(private readonly OfficerScope $scope)
    {
    }

    private function user(): User
    {
        return auth()->user();
    }

    private function prefix(): string
    {
        return str_replace('-', '.', $this->user()->role->slug);
    }

    /** @return array<int, int> */
    private function departments(): array
    {
        return $this->scope->departmentIds($this->user());
    }

    private function period(Request $request): array
    {
        $data = $request->validate(['academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'], 'semester' => 'required|in:1,2,3']);

        return [$data['academic_year'], $data['semester']];
    }

    // ---------------------------------------------------------------- HOD: registrations

    public function registrations()
    {
        $pending = Enrollment::with(['student.user', 'course'])
            ->where('status', 'pending')
            ->whereHas('course', fn ($q) => $q->where('university_id', $this->user()->university_id)->whereIn('department_id', $this->departments() ?: [0]))
            ->orderBy('created_at')->paginate(50);

        return view('officer.registrations', ['pending' => $pending, 'scopeLabel' => $this->scope->scopeLabel($this->user()), 'hodStep' => (bool) current_institution()?->setting('registration_requires_hod_approval')]);
    }

    public function approveRegistration(Enrollment $enrollment, CourseRegistrationService $service)
    {
        $this->scope->authorizeCourse($this->user(), $enrollment->course);
        abort_unless($enrollment->status === 'pending', 422, 'This registration is not awaiting approval.');
        if (! $enrollment->course->university?->setting('registration_requires_hod_approval')) {
            return $this->error('Your institution does not use a head-of-department step for registrations; the registry approves them directly.');
        }
        if ($enrollment->hod_approved_at) {
            return $this->error('You have already approved this registration. It is waiting for the registry.');
        }
        $service->hodApprove($enrollment, $this->user());
        $this->logActivity('registration.hod_approved', "Registration #{$enrollment->id} approved by HOD", Enrollment::class, $enrollment->id);

        return $this->success('Registration approved for your department. The registry gives the final approval.');
    }

    public function rejectRegistration(Request $request, Enrollment $enrollment, CourseRegistrationService $service)
    {
        $this->scope->authorizeCourse($this->user(), $enrollment->course);
        abort_unless($enrollment->status === 'pending', 422, 'This registration is not awaiting approval.');
        $data = $request->validate(['note' => 'required|string|max:255']);
        $service->reject($enrollment, $this->user(), $data['note']);
        $this->logActivity('registration.hod_rejected', "Registration #{$enrollment->id} declined by HOD: {$data['note']}", Enrollment::class, $enrollment->id);

        return $this->success('Registration declined and the student was told why.');
    }

    // ---------------------------------------------------------------- HOD + faculty officer: results review

    private function reviewStep(): string
    {
        return $this->user()->hasRole(Role::FACULTY_OFFICER) ? 'faculty' : 'hod';
    }

    private function stepEnabled(): bool
    {
        $setting = $this->reviewStep() === 'faculty' ? 'results_require_faculty_review' : 'results_require_hod_review';

        return (bool) current_institution()?->setting($setting);
    }

    public function results(ResultWorkflowService $workflow)
    {
        $institutionId = (int) $this->user()->university_id;
        $all = $workflow->pendingBatches($institutionId, $this->departments());
        $courses = Course::whereIn('id', $all->pluck('course_id'))->get()->keyBy('id');
        $step = $this->reviewStep();
        $batches = $all->map(function ($b) use ($courses, $workflow, $step) {
            $b->actionable = isset($courses[$b->course_id]) && $b->approval_stage === $workflow->stageBefore($step, $courses[$b->course_id]);

            return $b;
        });

        return view('officer.results', [
            'batches' => $batches, 'courses' => $courses, 'step' => $step, 'enabled' => $this->stepEnabled(),
            'scopeLabel' => $this->scope->scopeLabel($this->user()), 'prefix' => $this->prefix(),
        ]);
    }

    public function decideResults(Request $request, Course $course, ResultWorkflowService $workflow)
    {
        $this->scope->authorizeCourse($this->user(), $course);
        [$year, $semester] = $this->period($request);
        $data = $request->validate(['action' => 'required|in:approve,return', 'note' => 'required_if:action,return|nullable|string|max:500']);
        if (! $this->stepEnabled()) {
            return $this->error('Your institution has not switched on this review step.');
        }
        $step = $this->reviewStep();
        $count = $data['action'] === 'approve'
            ? ($step === 'faculty' ? $workflow->facultyApprove($this->user(), $course, $year, $semester) : $workflow->hodApprove($this->user(), $course, $year, $semester))
            : $workflow->officerReturn($this->user(), $step, $course, $year, $semester, $data['note']);
        if ($count === 0) {
            return $this->error('No results were at your review stage for that action.');
        }

        return $this->success($data['action'] === 'approve'
            ? "{$count} result(s) approved at " . ($step === 'faculty' ? 'faculty' : 'department') . ' level and passed on for institution approval.'
            : "{$count} result(s) returned to the lecturer.");
    }

    // ---------------------------------------------------------------- HOD: lecturer allocation

    public function allocateLecturer(Request $request, Course $course)
    {
        $this->scope->authorizeCourse($this->user(), $course);
        $data = $request->validate(['lecturer_id' => ['nullable', 'integer']]);
        $lecturer = null;
        if (! empty($data['lecturer_id'])) {
            $lecturer = Lecturer::withoutGlobalScope('institution')->find($data['lecturer_id']);
            abort_unless($lecturer && (int) $lecturer->university_id === (int) $this->user()->university_id, 404);
            if (! $this->scope->coversDepartment($this->user(), $lecturer->department_id)) {
                return back()->withErrors(['lecturer_id' => 'Choose a lecturer from your department.']);
            }
        }
        $before = $course->lecturer_id;
        $course->update(['lecturer_id' => $lecturer?->id]);
        ActivityLog::log('course.lecturer_allocated', "Course {$course->code} allocated to lecturer #" . ($lecturer?->id ?? 'none') . ' by HOD', ['entity_type' => Course::class, 'entity_id' => $course->id, 'old_values' => ['lecturer_id' => $before], 'new_values' => ['lecturer_id' => $lecturer?->id]]);
        if ($lecturer?->user_id) {
            app(\App\Services\Notifications\Notifier::class)->send($lecturer->user_id, 'teaching', 'New course allocation', "You have been allocated {$course->code} {$course->name}.", ['url' => route('lecturer.courses'), 'dedupe_key' => "course-allocated:{$course->id}:{$lecturer->id}"]);
        }

        return $this->success($lecturer ? "{$course->code} allocated to {$lecturer->user?->name}." : "{$course->code} is now unallocated.");
    }

    // ---------------------------------------------------------------- HOD: low attendance

    public function attendance(Request $request, AttendanceService $attendance, AcademicCalendar $calendar)
    {
        $institution = current_institution();
        $year = $request->input('academic_year', $calendar->currentAcademicYear($institution->id));
        $semester = (string) $request->input('semester', $calendar->currentSemester($institution->id));
        $threshold = (float) $institution->setting('attendance_threshold');
        $courses = Course::where('university_id', $institution->id)->whereIn('department_id', $this->departments() ?: [0])->orderBy('code')->get();
        $rows = collect();
        foreach ($courses as $course) {
            $studentIds = Enrollment::where('course_id', $course->id)->where('academic_year', $year)->where('semester', $semester)->where('status', 'enrolled')->pluck('student_id');
            foreach (Student::with('user')->whereIn('id', $studentIds)->get() as $student) {
                $summary = $attendance->summary($student, $course->id, $year, $semester);
                if ($summary['percentage'] !== null && $summary['percentage'] < $threshold) {
                    $rows->push(['course' => $course, 'student' => $student, 'summary' => $summary]);
                }
            }
        }

        return view('officer.attendance', ['rows' => $rows, 'threshold' => $threshold, 'year' => $year, 'semester' => $semester, 'scopeLabel' => $this->scope->scopeLabel($this->user())]);
    }

    public function alertAttendance(Request $request, Course $course, AttendanceService $attendance)
    {
        $this->scope->authorizeCourse($this->user(), $course);
        [$year, $semester] = $this->period($request);
        $sent = $attendance->alertLowAttendance($course, $year, $semester);
        $this->logActivity('attendance.hod_alerted', "HOD sent low-attendance warnings for {$course->code} ({$sent})", Course::class, $course->id);

        return $this->success($sent ? "{$sent} student(s) warned about low attendance in {$course->code}." : 'No new warnings were needed (students already warned, or too few registers this term).');
    }

    // ---------------------------------------------------------------- Faculty officer: reports

    public function report(Request $request, AcademicCalendar $calendar, GpaCalculator $gpa)
    {
        $institution = current_institution();
        $year = $request->input('academic_year', $calendar->currentAcademicYear($institution->id));
        $departments = Department::whereIn('id', $this->departments() ?: [0])->orderBy('name')->get();
        $rows = $departments->map(function (Department $d) use ($year) {
            $courseIds = Course::where('department_id', $d->id)->pluck('id');

            return [
                'department' => $d,
                'students' => Student::where('department_id', $d->id)->count(),
                'lecturers' => Lecturer::where('department_id', $d->id)->count(),
                'courses' => $courseIds->count(),
                'unallocated' => Course::where('department_id', $d->id)->where('status', 'active')->whereNull('lecturer_id')->count(),
                'registrations' => Enrollment::whereIn('course_id', $courseIds)->where('academic_year', $year)->where('status', 'enrolled')->count(),
                'awaiting_review' => Result::whereIn('course_id', $courseIds)->where('academic_year', $year)->whereIn('approval_stage', ['submitted', 'hod_approved', 'faculty_approved', 'approved'])->count(),
                'published' => Result::whereIn('course_id', $courseIds)->where('academic_year', $year)->where('status', 'published')->count(),
                'average_score' => round((float) Result::whereIn('course_id', $courseIds)->where('academic_year', $year)->where('status', 'published')->avg('total_score'), 1),
            ];
        });

        if ($request->query('format') === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Department', 'Students', 'Lecturers', 'Courses', 'Unallocated courses', 'Registrations', 'Results awaiting review', 'Published results', 'Average published score']);
                foreach ($rows as $r) {
                    fputcsv($out, [$r['department']->name, $r['students'], $r['lecturers'], $r['courses'], $r['unallocated'], $r['registrations'], $r['awaiting_review'], $r['published'], $r['average_score']]);
                }
                fclose($out);
            }, "faculty-report-{$year}.csv", ['Content-Type' => 'text/csv']);
        }

        return view('officer.report', ['rows' => $rows, 'year' => $year, 'scopeLabel' => $this->scope->scopeLabel($this->user())]);
    }

    // ---------------------------------------------------------------- Faculty officer (read-only) + department officer (manage): timetable

    public function timetable(Request $request, AcademicCalendar $calendar)
    {
        $institution = current_institution();
        $year = $request->input('academic_year', $calendar->currentAcademicYear($institution->id));
        $entries = Timetable::with(['course', 'lecturer.user', 'department'])
            ->whereHas('course', fn ($q) => $q->where('university_id', $institution->id)->whereIn('department_id', $this->departments() ?: [0]))
            ->where('academic_year', $year)->orderBy('entry_type')->orderBy('day')->orderBy('start_time')->get();
        $canManage = $this->user()->hasRole(Role::DEPARTMENT_OFFICER);

        return view('officer.timetable', [
            'entries' => $entries, 'year' => $year, 'canManage' => $canManage, 'prefix' => $this->prefix(),
            'days' => TimetableController::DAYS,
            'courses' => $canManage ? Course::where('university_id', $institution->id)->whereIn('department_id', $this->departments() ?: [0])->where('status', 'active')->orderBy('code')->get() : collect(),
            'lecturers' => $canManage ? Lecturer::with('user')->whereIn('department_id', $this->departments() ?: [0])->get() : collect(),
            'venues' => $canManage ? Venue::orderBy('name')->get() : collect(),
            'scopeLabel' => $this->scope->scopeLabel($this->user()),
        ]);
    }

    public function storeTimetable(Request $request, TimetableEntryService $entries)
    {
        $institutionId = (int) $this->user()->university_id;
        if ($request->filled('course_id')) {
            $this->scope->authorizeCourse($this->user(), Course::withoutGlobalScope('institution')->find($request->integer('course_id')));
        }
        $data = $entries->validate($request, $institutionId, $this->departments());
        $entries->guard($institutionId, $data);
        $entry = Timetable::create($data);
        ActivityLog::log('timetable.created', "Timetable entry #{$entry->id} created for {$entry->course->code} by department officer", ['entity_type' => Timetable::class, 'entity_id' => $entry->id]);
        $entries->announce($entry, 'added');

        return redirect()->route('department.officer.timetable', ['academic_year' => $entry->academic_year])->with('success', 'Timetable entry created. The lecturer and registered students have been notified.');
    }

    public function destroyTimetable(Timetable $timetable, TimetableEntryService $entries)
    {
        $this->scope->authorizeCourse($this->user(), $timetable->course()->withoutGlobalScope('institution')->first());
        $entries->announce($timetable, 'cancelled');
        ActivityLog::log('timetable.deleted', "Timetable entry #{$timetable->id} removed by department officer", ['entity_type' => Timetable::class, 'entity_id' => $timetable->id, 'severity' => 'warning']);
        $timetable->delete();

        return back()->with('success', 'Timetable entry removed. Affected users have been notified.');
    }

    // ---------------------------------------------------------------- Department officer: student records and course list

    private function authorizeStudent(?Student $student): Student
    {
        abort_unless($student && (int) $student->university_id === (int) $this->user()->university_id, 404);
        abort_unless($this->scope->coversDepartment($this->user(), $student->department_id), 403, 'This student is outside your department.');

        return $student;
    }

    public function student(Student $student, GpaCalculator $gpa, AttendanceService $attendance)
    {
        $this->authorizeStudent($student);
        $student->load(['user', 'department', 'programme', 'enrollments.course']);

        return view('officer.student', [
            'student' => $student,
            'cgpa' => $gpa->cgpa($student),
            'attendance' => $attendance->summary($student),
            'programmes' => Programme::where('department_id', $student->department_id)->orderBy('name')->get(),
            'canEdit' => $this->user()->hasRole(Role::DEPARTMENT_OFFICER),
            'prefix' => $this->prefix(),
        ]);
    }

    public function updateStudent(Request $request, Student $student)
    {
        $this->authorizeStudent($student);
        $data = $request->validate([
            'year' => 'required|integer|min:1|max:7',
            'programme_id' => ['nullable', 'integer', Rule::exists('programmes', 'id')->where('department_id', $student->department_id)],
            'phone' => 'nullable|string|max:30',
        ]);
        $before = ['year' => $student->year, 'programme_id' => $student->programme_id, 'phone' => $student->user?->phone];
        $student->update(['year' => (string) $data['year'], 'programme_id' => $data['programme_id'] ?? null]);
        $student->user?->update(['phone' => $data['phone'] ?? null]);
        $this->logActivity('students.department_update', "Student {$student->student_id} record updated by department officer", Student::class, $student->id, $before, $data);

        return $this->success('Student record updated.');
    }

    public function storeCourse(Request $request)
    {
        $department = (int) ($this->departments()[0] ?? 0);
        abort_unless($department, 403, 'Your account is not assigned to a department.');
        $institutionId = (int) $this->user()->university_id;
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('courses', 'code')->where('university_id', $institutionId)],
            'name' => 'required|string|max:150',
            'credits' => 'required|integer|min:0|max:12',
            'year' => 'required|integer|min:1|max:7',
            'semester' => 'required|in:1,2,3',
            'type' => 'required|in:core,elective',
        ]);
        $course = Course::create($data + ['university_id' => $institutionId, 'department_id' => $department, 'year' => (string) $data['year'], 'hours_per_week' => max(1, (int) $data['credits']), 'status' => 'active']);
        ActivityLog::log('course.created', "Course {$course->code} added to the department list by department officer", ['entity_type' => Course::class, 'entity_id' => $course->id]);

        return $this->success("{$course->code} added to your department's course list.");
    }

    public function toggleCourse(Course $course)
    {
        $this->scope->authorizeCourse($this->user(), $course);
        $course->update(['status' => $course->status === 'active' ? 'inactive' : 'active']);
        ActivityLog::log('course.status_changed', "Course {$course->code} set to {$course->status} by department officer", ['entity_type' => Course::class, 'entity_id' => $course->id]);

        return $this->success("{$course->code} is now {$course->status}.");
    }

    // ---------------------------------------------------------------- Department officer: enquiries

    public function enquiries()
    {
        $enquiries = Enquiry::where('university_id', $this->user()->university_id)->latest()->paginate(25);

        return view('officer.enquiries', ['enquiries' => $enquiries]);
    }

    public function updateEnquiry(Request $request, Enquiry $enquiry)
    {
        abort_unless((int) $enquiry->university_id === (int) $this->user()->university_id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))]]);
        $enquiry->update(['status' => $data['status'], 'responded_at' => $data['status'] === 'new' ? null : ($enquiry->responded_at ?? now())]);
        $this->logActivity('enquiry.status', "Enquiry #{$enquiry->id} marked {$data['status']} by department officer", Enquiry::class, $enquiry->id);

        return $this->success('Enquiry updated.');
    }
}
