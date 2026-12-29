<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Attendance;
use App\Models\Result;
use App\Models\Payment;
use App\Models\Notification;
use App\Models\Announcement;
use App\Models\Discussion;
use App\Models\Timetable;
use App\Models\ParentChildLink;
use App\Services\AcademicPerformanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    private function getStudent()
    {
        return auth()->user()->student;
    }

    public function index()
    {
        $student = $this->getStudent();

        // Ensure student exists
        if (!$student) {
            return $this->error('Student profile not found. Please contact support.');
        }

        $academicPerformance = app(AcademicPerformanceService::class)->analyze($student);
        $stats = [
            'cgpa' => $academicPerformance['cgpa'] ?? 0,
            'current_gpa' => $academicPerformance['current_gpa'] ?? 0,
            'passed_courses' => $academicPerformance['passed_courses'],
            'failed_courses' => $academicPerformance['failed_courses'],
            'academic_status' => $academicPerformance['academic_status'],
            'current_semester' => $student->semester,
            'current_year' => $student->year,
            'total_credits' => $student->total_credits,
            'academic_standing' => $academicPerformance['academic_status'],
            'attendance_rate' => $student->getAttendanceRate(),
        ];

        $currentEnrollments = $student->getCurrentEnrollments();
        $recentResults = $student->getRecentResults(5);
        $attendanceStats = $student->getAttendanceStats();
        $paymentSummary = $student->getPaymentSummary();

        $gradeDistribution = $student->getGradeDistribution();
        $performanceTrend = $student->getPerformanceTrend();

        $unreadNotifications = auth()->user()->notifications()->unread()->count();

        $recentAnnouncements = Announcement::published()
            ->forUniversity($student->university_id)
            ->byAudience('students')
            ->latest()
            ->limit(5)
            ->get();

        $upcomingDiscussions = Discussion::active()->visibleTo(auth()->user())
            ->byCategory('academic')
            ->latest()
            ->limit(5)
            ->get();

        $pendingParentLinks = $student->parentChildLinks()
            ->where('status', 'pending')
            ->with('parent.user')
            ->latest('requested_at')
            ->get();

        $calendar = app(\App\Services\Academic\AcademicCalendar::class);
        $term = $calendar->currentTerm($student->university_id);
        $registrationOpen = $calendar->registrationOpen($student->university_id);
        $todayClasses = Timetable::with('course')->where('entry_type', 'class')
            ->whereIn('course_id', $currentEnrollments->pluck('course_id'))
            ->where('day', now()->format('l'))->orderBy('start_time')->get();
        $invoiceBalance = \App\Models\Invoice::where('student_id', $student->id)->whereNull('cancelled_at')->get()->sum(fn ($i) => $i->balance());
        $hasInvoices = \App\Models\Invoice::where('student_id', $student->id)->exists();
        $pendingRegistrations = Enrollment::where('student_id', $student->id)->where('status', 'pending')->count();
        $cgpa = app(\App\Services\Academic\GpaCalculator::class)->cgpa($student);
        $scale = app(\App\Services\Academic\GradingService::class)->defaultScale($student->university_id);
        $attendanceSummary = app(\App\Services\Academic\AttendanceService::class)->summary($student);

        $this->logActivity('viewed_dashboard', 'Student accessed dashboard');

        return view('dashboard.student', compact(
            'term', 'registrationOpen', 'todayClasses', 'invoiceBalance', 'hasInvoices', 'pendingRegistrations', 'cgpa', 'scale', 'attendanceSummary',
            'stats',
            'currentEnrollments',
            'recentResults',
            'attendanceStats',
            'paymentSummary',
            'gradeDistribution',
            'performanceTrend',
            'unreadNotifications',
            'recentAnnouncements',
            'upcomingDiscussions'
            , 'pendingParentLinks'
        ));
    }

    public function courses()
    {
        $student = $this->getStudent();
        $academicYear = $this->currentAcademicYear();
        $enrollments = Enrollment::where('student_id', $student->id)
            ->where('status', 'enrolled')
            ->where('semester', $student->semester)
            ->where('academic_year', $academicYear)
            ->whereHas('course', fn ($query) => $query
                ->where('university_id', $student->university_id)
                ->where('department_id', $student->department_id)
                ->where('year', $student->year)
                ->where('semester', $student->semester)
                ->where('status', 'active')
                ->where(function ($sessionQuery) use ($academicYear) {
                    $sessionQuery->whereNull('academic_year')->orWhere('academic_year', $academicYear);
                }))
            ->with(['course.lecturer.user', 'course.department'])
            ->latest()
            ->paginate(15);

        $availableCourses = Course::where('university_id', $student->university_id)
            ->where('department_id', $student->department_id)
            ->where('year', $student->year)
            ->where('semester', $student->semester)
            ->where(function ($query) use ($academicYear) {
                $query->whereNull('academic_year')->orWhere('academic_year', $academicYear);
            })
            ->where('status', 'active')
            ->whereNotIn('id', function ($query) use ($student, $academicYear) {
                $query->select('course_id')->from('enrollments')
                    ->where('student_id', $student->id)
                    ->where('status', 'enrolled')
                    ->where('semester', $student->semester)
                    ->where('academic_year', $academicYear);
            })
            ->with(['lecturer.user', 'department'])
            ->get();

        return view('student.courses.index', compact('enrollments', 'availableCourses'));
    }

    public function enrollCourse(Request $request)
    {
        $student = $this->getStudent();
        $academicYear = $this->currentAcademicYear();

        if ($student->enrollment_status !== 'active') {
            abort(403, 'Only active students can enroll in courses.');
        }

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $course = Course::findOrFail($validated['course_id']);

        if ($course->university_id !== $student->university_id
            || $course->department_id !== $student->department_id
            || $course->year !== $student->year
            || $course->semester !== $student->semester
            || ($course->academic_year !== null && $course->academic_year !== $academicYear)
            || $course->status !== 'active') {
            abort(403, 'You cannot enroll in this course.');
        }

        $existing = Enrollment::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->where('semester', $student->semester)
            ->where('academic_year', $academicYear)
            ->first();

        if ($existing?->status === 'enrolled') {
            return $this->error('You are already enrolled in this course.');
        }
        if ($existing?->status === 'pending') {
            return $this->error('Your registration for this course is already awaiting approval.');
        }

        $registration = app(\App\Services\Academic\CourseRegistrationService::class);
        if ($blockers = $registration->blockers($student, $course, $academicYear, (string) $student->semester)) {
            return $this->error(implode(' ', $blockers));
        }
        $needsApproval = $registration->requiresApproval($student);
        $status = $needsApproval ? 'pending' : 'enrolled';

        $enrolledCount = Enrollment::where('course_id', $course->id)
            ->where('semester', $student->semester)
            ->where('academic_year', $academicYear)
            ->where('status', 'enrolled')
            ->count();
        if ($course->max_students && $enrolledCount >= $course->max_students) {
            return $this->error('This course has reached maximum capacity.');
        }

        if ($existing) {
            $existing->update(['status' => $status, 'enrollment_date' => now(), 'approved_by' => null, 'approved_at' => null, 'decision_note' => null]);
        } else {
            Enrollment::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'lecturer_id' => $course->lecturer_id,
                'semester' => $student->semester,
                'academic_year' => $academicYear,
                'status' => $status,
                'enrollment_date' => now(),
            ]);
        }

        if ($needsApproval) {
            return $this->success('Registration for ' . $course->name . ' submitted. It will count once your department approves it.');
        }

        // Update total credits
        $student->update([
            'total_credits' => $student->total_credits + $course->credits,
        ]);

        return $this->success('Successfully enrolled in ' . $course->name);
    }

    public function dropCourse(Enrollment $enrollment)
    {
        $student = $this->getStudent();

        if ($enrollment->student_id !== $student->id || ! in_array($enrollment->status, ['enrolled', 'pending'], true)) {
            abort(403);
        }
        if (Result::where('student_id', $student->id)->where('course_id', $enrollment->course_id)->where('academic_year', $enrollment->academic_year)->where('semester', $enrollment->semester)->exists()) {
            return $this->error('This course already has a result recorded and can no longer be dropped. Contact your department.');
        }
        $wasEnrolled = $enrollment->status === 'enrolled';

        $enrollment->update(['status' => 'dropped']);
        if (! $wasEnrolled) {
            return $this->success('Registration request withdrawn.');
        }

        // Update total credits
        if ($enrollment->course) {
            $student->update([
                'total_credits' => max(0, $student->total_credits - $enrollment->course->credits),
            ]);
        }

        return $this->success('Course dropped successfully.');
    }

    private function currentAcademicYear(): string
    {
        return app(\App\Services\Academic\AcademicCalendar::class)->currentAcademicYear($this->getStudent()?->university_id);
    }

    public function attendance(Request $request)
    {
        $student = $this->getStudent();
        $academicYear = $this->currentAcademicYear();
        $courses = $student->courses()
            ->where('courses.status', 'active')
            ->where('courses.university_id', $student->university_id)
            ->where('courses.department_id', $student->department_id)
            ->where('courses.year', $student->year)
            ->where('courses.semester', $student->semester)
            ->where(function ($query) use ($academicYear) {
                $query->whereNull('courses.academic_year')->orWhere('courses.academic_year', $academicYear);
            })
            ->wherePivot('status', 'enrolled')
            ->wherePivot('semester', $student->semester)
            ->wherePivot('academic_year', $academicYear)
            ->orderBy('courses.code')
            ->get();

        $selectedCourse = $request->integer('course') ?: null;
        if ($selectedCourse !== null && ! $courses->contains('id', $selectedCourse)) {
            abort(403, 'You do not have access to attendance for this course.');
        }

        $selectedMonth = $request->integer('month') ?: null;
        if ($selectedMonth !== null && ($selectedMonth < 1 || $selectedMonth > 12)) {
            abort(422, 'The selected month is invalid.');
        }

        $query = Attendance::with('course')
            ->where('student_id', $student->id)
            ->whereIn('course_id', $courses->pluck('id'));

        if ($selectedCourse !== null) {
            $query->where('course_id', $selectedCourse);
        }

        if ($selectedMonth !== null) {
            $query->whereMonth('date', $selectedMonth);
        }

        $attendance = $query->latest('date')->paginate(30)->withQueryString();
        $stats = $student->getAttendanceStats();

        return view('student.attendance.index', compact(
            'attendance', 'stats', 'courses', 'selectedCourse', 'selectedMonth', 'academicYear'
        ));
    }

    public function results(Request $request)
    {
        $student = $this->getStudent();
        $query = Result::with('course')
            ->where('student_id', $student->id)
            ->where('status', 'published');

        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        if ($request->filled('academic_year')) {
            $query->where('academic_year', $request->academic_year);
        }

        $results = $query->latest('published_at')->paginate(20)->withQueryString();
        $gradeDistribution = $student->getGradeDistribution();
        $performance = app(\App\Services\AcademicPerformanceService::class)->analyze($student);

        return view('student.results.index', compact('results', 'gradeDistribution', 'performance'));
    }

    public function timetable()
    {
        $student = $this->getStudent();
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        $academicYear = $this->currentAcademicYear();
        $schedule = Timetable::where('department_id', $student->department_id)
            ->where('year', $student->year)
            ->where('semester', $student->semester)
            ->where('academic_year', $academicYear)
            ->whereHas('course', fn ($query) => $query
                ->where('university_id', $student->university_id)
                ->where('department_id', $student->department_id)
                ->where('year', $student->year)
                ->where('semester', $student->semester)
                ->where('status', 'active'))
            ->whereHas('course.enrollments', fn ($query) => $query->where('student_id', $student->id)->where('status', 'enrolled')->whereColumn('semester', 'timetables.semester')->whereColumn('academic_year', 'timetables.academic_year'))
            ->with(['course', 'lecturer.user'])
            ->orderBy('start_time')
            ->get()
            ->groupBy('day');
        $schedule = collect($days)->mapWithKeys(fn ($day) => [$day => $schedule->get($day, collect())]);

        return view('student.timetable', compact('schedule', 'days', 'academicYear'));
    }

    public function parentRequests()
    {
        $links = $this->getStudent()->parentChildLinks()->with('parent.user')->latest('requested_at')->get();
        return view('student.parent-requests', compact('links'));
    }

    public function approveParentRequest(ParentChildLink $link)
    {
        $student = $this->getStudent();
        if ($link->student_id !== $student->id || $link->status !== 'pending') abort(403);
        $link->update(['status' => 'approved', 'approved_at' => now(), 'rejected_at' => null, 'revoked_at' => null]);
        $this->updateConnectionNotification($link, 'approved');
        $this->logActivity('parent_access_granted', 'Student approved parent access', ParentChildLink::class, $link->id);
        Notification::sendToUser($link->parent->user_id, 'Student approved your request', $link->verified_at ? 'Your parent connection is now active.' : 'The institution will verify your relationship before records are shared.', ['type' => 'success', 'category' => 'academic']);
        return back()->with('success', $link->verified_at ? 'Parent connection is now active.' : 'Approved. The institution will verify the relationship before anything is shared.');
    }

    public function rejectParentRequest(ParentChildLink $link)
    {
        $student = $this->getStudent();
        if ($link->student_id !== $student->id || $link->status !== 'pending') abort(403);
        $link->update(['status' => 'rejected', 'rejected_at' => now(), 'approved_at' => null]);
        $this->updateConnectionNotification($link, 'rejected');
        $this->logActivity('parent_access_rejected', 'Student rejected a parent access request', ParentChildLink::class, $link->id);
        return back()->with('success', 'Parent connection request rejected.');
    }

    /**
     * Withdraw consent for an approved parent connection. Access ends
     * immediately because every parent view requires an approved link.
     */
    public function revokeParentAccess(ParentChildLink $link)
    {
        $student = $this->getStudent();
        if ($link->student_id !== $student->id || $link->status !== 'approved') abort(403);
        $link->update(['status' => 'rejected', 'rejected_at' => now(), 'revoked_at' => now(), 'approved_at' => null, 'verified_at' => null, 'verified_by' => null]);
        Notification::sendToUser($link->parent->user_id, 'Parent Connection Ended', 'The student has withdrawn your access to their academic information.', ['type' => 'warning', 'category' => 'academic']);
        $this->logActivity('parent_access_revoked', 'Student withdrew parent access', ParentChildLink::class, $link->id);
        return back()->with('success', 'Parent access withdrawn. They can no longer see your records.');
    }

    private function updateConnectionNotification(ParentChildLink $link, string $status): void
    {
        $notification = auth()->user()->notifications()
            ->where('category', 'parent_connection')
            ->whereJsonContains('metadata->link_id', $link->id)
            ->latest()
            ->first();
        if ($notification) {
            $metadata = $notification->metadata ?? [];
            $metadata['status'] = $status;
            $notification->update(['metadata' => $metadata, 'type' => $status === 'approved' ? 'success' : 'danger']);
        }
    }

    public function payments()
    {
        $student = $this->getStudent();
        $payments = Payment::where('student_id', $student->id)
            ->latest()
            ->paginate(15);

        $summary = $student->getPaymentSummary();

        return view('student.payments.index', compact('payments', 'summary'));
    }

    public function profile()
    {
        $student = $this->getStudent();
        return view('student.profile', compact('student'));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
        ]);

        $user = auth()->user();
        $user->update($validated);

        return $this->success('Profile updated successfully.');
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        auth()->user()->update([
            'password' => bcrypt($validated['password']),
        ]);

        return $this->success('Password changed successfully.');
    }

    public function notifications()
    {
        $notifications = auth()->user()->notifications()
            ->latest()
            ->paginate(20);

        // Mark all as read
        auth()->user()->notifications()->unread()->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return view('student.notifications', compact('notifications'));
    }

    public function community()
    {
        $discussions = Discussion::active()->visibleTo(auth()->user())
            ->with(['user', 'comments'])
            ->latest()
            ->paginate(15);

        $categories = ['general', 'academic', 'administrative', 'social', 'career', 'help'];

        return view('student.community', compact('discussions', 'categories'));
    }

    public function gpaAnalytics()
    {
        $student = $this->getStudent();
        $academicPerformance = app(AcademicPerformanceService::class)->analyze($student);

        return view('student.gpa-analytics', [
            'academicPerformance' => $academicPerformance,
            'currentGPA' => $academicPerformance['current_gpa'],
            'semesterGPA' => $academicPerformance['semester_gpa'],
            'gradeDistribution' => $academicPerformance['grade_distribution'],
        ]);
    }
}
