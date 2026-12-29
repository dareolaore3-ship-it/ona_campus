<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Attendance;
use App\Models\Result;
use App\Models\Student;
use App\Models\Notification;
use App\Models\Message;
use App\Models\ParentModel;
use App\Models\Enrollment;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LecturerController extends Controller
{
    private function getLecturer()
    {
        return auth()->user()->lecturer;
    }

    public function index()
    {
        $lecturer = $this->getLecturer();

        $stats = $lecturer->getPerformanceMetrics();

        $myCourses = Course::where('lecturer_id', $lecturer->id)
            ->where('university_id', $lecturer->university_id)
            ->withCount(['enrollments' => function ($q) {
                $q->where('status', 'enrolled');
            }])
            ->active()
            ->get();

        $recentAttendance = Attendance::with(['student.user', 'course'])
            ->where('lecturer_id', $lecturer->id)
            ->latest('date')
            ->limit(10)
            ->get();

        $recentResults = Result::with(['student.user', 'course'])
            ->where('lecturer_id', $lecturer->id)
            ->where('status', 'published')
            ->latest('published_at')
            ->limit(10)
            ->get();

        $unreadNotifications = auth()->user()->notifications()->unread()->count();
        $unreadMessages = Message::where('receiver_id', auth()->id())->unread()->count();

        $schedule = $lecturer->getWeeklySchedule();

        $calendar = app(\App\Services\Academic\AcademicCalendar::class);
        $term = $calendar->currentTerm($lecturer->university_id);
        $todayClasses = Timetable::with('course')->where('lecturer_id', $lecturer->id)
            ->where(fn ($q) => $q->where('entry_type', 'class')->orWhereNull('entry_type'))
            ->where('day', now()->format('l'))->orderBy('start_time')->get();
        $resultQueue = [
            'draft' => Result::where('lecturer_id', $lecturer->id)->where('status', 'draft')->where(fn ($q) => $q->where('approval_stage', 'draft')->orWhereNull('approval_stage'))->count(),
            'submitted' => Result::where('lecturer_id', $lecturer->id)->where('status', 'draft')->where('approval_stage', 'submitted')->count(),
            'returned' => Result::where('lecturer_id', $lecturer->id)->where('status', 'draft')->where('approval_stage', 'rejected')->count(),
        ];
        $requiresApproval = (bool) $lecturer->university?->setting('results_require_approval');

        $this->logActivity('viewed_dashboard', 'Lecturer accessed dashboard');

        return view('dashboard.lecturer', compact(
            'stats',
            'myCourses',
            'recentAttendance',
            'recentResults',
            'unreadNotifications',
            'unreadMessages',
            'schedule',
            'term',
            'todayClasses',
            'resultQueue',
            'requiresApproval'
        ));
    }

    public function courses(Request $request)
    {
        $lecturer = $this->getLecturer();
        $courses = Course::where('lecturer_id', $lecturer->id)
            ->where('university_id', $lecturer->university_id)
            ->with(['department', 'enrollments.student.user'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('lecturer.courses.index', compact('courses'));
    }

    public function courseStudents(Course $course)
    {
        $this->authorizeCourse($course);

        $enrollments = $course->enrollments()
            ->where('status', 'enrolled')
            ->where('semester', $course->semester)
            ->when($course->academic_year, fn ($query) => $query->where('academic_year', $course->academic_year))
            ->whereHas('student', fn ($query) => $query
                ->where('university_id', $this->getLecturer()->university_id)
                ->where('enrollment_status', 'active'))
            ->with('student.user')
            ->paginate(30);

        return view('lecturer.courses.students', compact('course', 'enrollments'));
    }

    /**
     * RETIRED: the quick results page (four averaged components) was replaced by the
     * course gradebook (CA + exam -> approval -> publication). Old links land on the
     * gradebook for the course, or on the course list to pick one.
     */
    public function results(Request $request)
    {
        $lecturer = $this->getLecturer();
        if ($request->filled('course')) {
            $course = Course::where('lecturer_id', $lecturer->id)->where('university_id', $lecturer->university_id)->find((int) $request->course);
            if ($course) {
                return redirect()->route('lecturer.gradebook', $course)->with('info', 'Results are entered in the course gradebook.');
            }
        }

        return redirect()->route('lecturer.courses')->with('info', 'Results are entered in each course\'s gradebook. Choose a course and open Grades.');
    }

    /** RETIRED quick-entry write endpoints: they no longer write results. */
    public function uploadResults(Request $request)
    {
        abort(410, 'Quick results entry was retired. Enter CA and exam scores in the course gradebook instead.');
    }

    public function publishResults(Request $request)
    {
        abort(410, 'Quick results publishing was retired. Submit results from the course gradebook; your institution approves and publishes them.');
    }

    public function attendance(Request $request)
    {
        $lecturer = $this->getLecturer();
        $courses = Course::where('lecturer_id', $lecturer->id)->active()->get();
        $selectedCourse = $request->filled('course')
            ? $courses->firstWhere('id', (int) $request->course)
            : null;
        $selectedDate = $request->input('date', today()->toDateString());
        $enrolledStudents = collect();
        $existingAttendance = collect();

        if ($selectedCourse) {
            $enrolledStudents = $selectedCourse->enrollments()
                ->where('status', 'enrolled')
                ->where('semester', $selectedCourse->semester)
                ->when($selectedCourse->academic_year, fn ($query) => $query->where('academic_year', $selectedCourse->academic_year))
                ->whereHas('student', fn ($query) => $query
                    ->where('university_id', $lecturer->university_id)
                    ->where('enrollment_status', 'active'))
                ->with('student.user')
                ->get()
                ->pluck('student');
            $existingAttendance = Attendance::where('course_id', $selectedCourse->id)
                ->whereDate('date', $selectedDate)
                ->get()
                ->keyBy('student_id');
        }

        $query = Attendance::with(['student.user', 'course'])
            ->where('lecturer_id', $lecturer->id)
            ->whereHas('course', fn ($courseQuery) => $courseQuery
                ->where('lecturer_id', $lecturer->id)
                ->where('university_id', $lecturer->university_id));

        if ($request->filled('course')) {
            $query->where('course_id', $request->course);
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        } else {
            $query->whereDate('date', today());
        }

        $attendance = $query->latest('date')->paginate(30)->withQueryString();

        return view('lecturer.attendance.index', compact(
            'attendance', 'courses', 'selectedCourse', 'selectedDate', 'enrolledStudents', 'existingAttendance'
        ));
    }

    public function timetable(\App\Services\Academic\PersonalTimetable $timetable)
    {
        return view('lecturer.timetable', $timetable->forLecturer($this->getLecturer()));
    }

    public function markAttendance(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:students,id',
            'attendance.*.status' => 'required|in:present,absent,late,excused',
            'attendance.*.remarks' => 'nullable|string',
        ]);

        $lecturer = $this->getLecturer();

        // Verify course belongs to lecturer
        $course = Course::findOrFail($validated['course_id']);
        if ($course->lecturer_id !== $lecturer->id || $course->university_id !== $lecturer->university_id) {
            abort(403);
        }

        DB::transaction(function () use ($validated, $lecturer) {
            foreach ($validated['attendance'] as $record) {
                if (!Enrollment::where('student_id', $record['student_id'])
                    ->where('course_id', $validated['course_id'])
                    ->whereHas('student', fn ($query) => $query->where('university_id', $lecturer->university_id))
                    ->whereHas('student', fn ($query) => $query->where('enrollment_status', 'active'))
                    ->where('semester', function ($query) use ($validated) {
                        $query->select('semester')->from('courses')->where('id', $validated['course_id']);
                    })
                    ->where('academic_year', function ($query) use ($validated) {
                        $query->selectRaw('COALESCE(academic_year, ?)', [now()->year . '-' . (now()->year + 1)])->from('courses')->where('id', $validated['course_id']);
                    })
                    ->where('status', 'enrolled')
                    ->exists()) {
                    abort(422, 'Every attendance student must be enrolled in the selected course.');
                }

                Attendance::updateOrCreate(
                    [
                        'student_id' => $record['student_id'],
                        'course_id' => $validated['course_id'],
                        'date' => $validated['date'],
                    ],
                    [
                        'lecturer_id' => $lecturer->id,
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'marked_by' => 'lecturer',
                    ]
                );
            }
        });

        return $this->success('Attendance marked successfully.');
    }

    public function studentPerformance(Student $student)
    {
        $lecturer = $this->getLecturer();

        // A lecturer may only open the profile of a student enrolled in one of
        // their own courses (previously any student's profile page was reachable).
        $teachesStudent = \App\Models\Enrollment::where('student_id', $student->id)
            ->whereHas('course', fn ($query) => $query->where('lecturer_id', $lecturer->id))
            ->exists();
        abort_unless($teachesStudent, 403, 'You can only view students enrolled in your courses.');

        $results = Result::where('student_id', $student->id)
            ->where('lecturer_id', $lecturer->id)
            ->where('status', 'published')
            ->with('course')
            ->latest()
            ->get();

        $attendance = Attendance::where('student_id', $student->id)
            ->where('lecturer_id', $lecturer->id)
            ->get();

        return view('lecturer.students.performance', compact('student', 'results', 'attendance'));
    }

    public function messages(Request $request)
    {
        $me = auth()->id();
        $messages = Message::where(fn ($q) => $q->where('receiver_id', $me)->orWhere('sender_id', $me))
            ->with(['sender', 'receiver'])
            ->notArchived()
            ->latest()
            ->paginate(20);

        // One row per person, newest message first.
        $conversations = $messages->getCollection()
            ->groupBy(fn ($m) => $m->sender_id === $me ? $m->receiver_id : $m->sender_id)
            ->map(fn ($group) => $group->first());

        // People this lecturer may write to: students on their courses and those students' parents.
        $lecturer = $this->getLecturer();
        $students = Student::with(['user', 'parents.user'])
            ->where('university_id', $lecturer->university_id)
            ->whereHas('enrollments', fn ($q) => $q->where('status', 'enrolled')
                ->whereHas('course', fn ($c) => $c->where('lecturer_id', $lecturer->id)))
            ->get()
            ->sortBy(fn ($s) => $s->user?->name);
        $contacts = $students->map(fn ($s) => ['id' => $s->user_id, 'label' => $s->user?->name . ' · student ' . $s->student_id])
            ->merge($students->flatMap(fn ($s) => $s->parents->map(fn ($p) => ['id' => $p->user_id, 'label' => $p->user?->name . ' · parent of ' . $s->user?->name])))
            ->filter(fn ($c) => $c['id'])
            ->unique('id')
            ->values();

        $partner = null;
        $thread = collect();
        if ($request->filled('with')) {
            $partner = $contacts->firstWhere('id', (int) $request->with) ? \App\Models\User::find((int) $request->with) : null;
            $partner ??= $conversations->has((int) $request->with) ? \App\Models\User::find((int) $request->with) : null;
            if ($partner) {
                $thread = Message::where(fn ($q) => $q->where('sender_id', $me)->where('receiver_id', $partner->id))
                    ->orWhere(fn ($q) => $q->where('sender_id', $partner->id)->where('receiver_id', $me))
                    ->orderBy('created_at')
                    ->get();
                Message::where('sender_id', $partner->id)->where('receiver_id', $me)->where('is_read', false)
                    ->update(['is_read' => true, 'read_at' => now()]);
            }
        }

        return view('lecturer.messages.index', compact('messages', 'conversations', 'contacts', 'partner', 'thread'));
    }

    public function sendMessage(Request $request)
    {
        $validated = $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string',
        ]);

        $receiver = \App\Models\User::findOrFail($validated['receiver_id']);
        if ($receiver->id === auth()->id() || $receiver->university_id !== auth()->user()->university_id) {
            abort(403, 'You can only message users in your university.');
        }

        $lecturer = $this->getLecturer();
        $canMessageStudent = Student::where('user_id', $receiver->id)
            ->where('university_id', $lecturer->university_id)
            ->whereHas('enrollments', fn ($query) => $query
                ->where('status', 'enrolled')
                ->whereHas('course', fn ($courseQuery) => $courseQuery->where('lecturer_id', $lecturer->id)))
            ->exists();
        $canMessageParent = ParentModel::where('user_id', $receiver->id)
            ->whereHas('students', fn ($query) => $query
                ->whereHas('enrollments', fn ($enrollmentQuery) => $enrollmentQuery
                    ->where('status', 'enrolled')
                    ->whereHas('course', fn ($courseQuery) => $courseQuery->where('lecturer_id', $lecturer->id))))
            ->exists();

        if (!$canMessageStudent && !$canMessageParent) {
            abort(403, 'You can only message students or parents connected to your courses.');
        }

        Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $validated['receiver_id'],
            'subject' => $validated['subject'],
            'content' => $validated['content'],
            'type' => 'direct',
        ]);

        // Send notification to receiver
        Notification::sendToUser($validated['receiver_id'], 
            'New Message from ' . auth()->user()->name,
            $validated['subject'] ?? 'You have a new message',
            ['type' => 'message']
        );

        return $this->success('Message sent successfully.');
    }

    private function authorizeCourse(Course $course): void
    {
        $lecturer = $this->getLecturer();
        if ($course->lecturer_id !== $lecturer->id || $course->university_id !== $lecturer->university_id) {
            abort(403, 'Unauthorized access to this course.');
        }
    }
}
