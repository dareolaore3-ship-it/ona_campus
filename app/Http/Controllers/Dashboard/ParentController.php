<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Notification;
use App\Models\Announcement;
use App\Models\Message;
use App\Models\Discussion;
use App\Models\ParentChildLink;
use Illuminate\Http\Request;

class ParentController extends Controller
{
    private function getParent()
    {
        return auth()->user()->parent()->first();
    }

    private function getApprovedChild($parent, int $studentId): Student
    {
        $student = $parent->students()->whereKey($studentId)->first();
        if (!$student) {
            abort(403, 'You do not have access to this student\'s records.');
        }

        return $student;
    }

    public function academicReport(Request $request)
    {
        $parent = $this->getParent();
        abort_unless($parent, 404, 'Parent profile not found.');
        $children = $parent->students()->with(['user', 'department'])->get();
        $report = null;
        if ($request->filled(['student_id', 'academic_year', 'semester'])) {
            $student = $this->getApprovedChild($parent, (int) $request->student_id);
            $report = app(\App\Services\ParentAcademicReportService::class)->buildReport($parent, $student, $request->academic_year, $request->semester);
        }
        return view('parent.academic-report', compact('children', 'report'));
    }

    public function sendAcademicReport(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer',
            'academic_year' => 'required|string|max:20',
            'semester' => 'required|in:1,2,3',
        ]);

        $parent = $this->getParent();
        abort_unless($parent, 404, 'Parent profile not found.');
        $student = $this->getApprovedChild($parent, (int) $validated['student_id']);
        $recipient = trim((string) $parent->user?->email);

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return $this->error('The parent account does not have a valid email address.');
        }

        $report = app(\App\Services\ParentAcademicReportService::class)
            ->buildReport($parent, $student, $validated['academic_year'], $validated['semester']);

        $mailer = app(\App\Services\Mail\ReportMailer::class);
        $delivery = $mailer->send(auth()->user(), $recipient,
            new \App\Mail\ParentAcademicReportMail($parent, $student, $validated['academic_year'], $validated['semester'], $report),
            'parent_academic_report', ['student_id' => $student->id, 'academic_year' => $validated['academic_year'], 'semester' => $validated['semester']]);
        $this->logActivity('parent_academic_report_email.' . $delivery->status, "Academic report email for {$student->student_id} to {$recipient}: {$delivery->status}.", 'student', $student->id, [], ['academic_year' => $validated['academic_year'], 'semester' => $validated['semester'], 'delivery_id' => $delivery->id]);

        [$level, $message] = $mailer->message($delivery);
        $back = back()->with($level, $message);
        if ($delivery->status !== \App\Models\ReportDelivery::SENT) {
            $back->with('report_download_url', route('parent.academic-report.pdf', $validated));
        }

        return $back;
    }

    public function downloadAcademicReport(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer',
            'academic_year' => 'required|string|max:20',
            'semester' => 'required|in:1,2,3',
        ]);
        $parent = $this->getParent();
        abort_unless($parent, 404, 'Parent profile not found.');
        $student = $this->getApprovedChild($parent, (int) $validated['student_id']);
        $report = app(\App\Services\ParentAcademicReportService::class)->buildReport($parent, $student, $validated['academic_year'], $validated['semester']);
        $mail = new \App\Mail\ParentAcademicReportMail($parent, $student, $validated['academic_year'], $validated['semester'], $report);
        $pdf = app(\App\Services\ParentAcademicReportPdfService::class)->generate($report);

        return response()->streamDownload(fn () => print($pdf), $mail->pdfFilename(), ['Content-Type' => 'application/pdf']);
    }

    public function index()
    {
        $parent = $this->getParent();

        if (!$parent) {
    abort(404, 'Parent profile not found.');
}

        $children = $parent->students()->with('user')->get();
        $childrenPerformance = $parent->getChildrenPerformance();

        $totalPaymentsDue = $parent->getTotalPaymentsDue();
        $unreadNotifications = auth()->user()->notifications()->unread()->count();
        $unreadMessages = Message::where('receiver_id', auth()->id())->unread()->count();

        $recentAnnouncements = Announcement::published()
            ->where('university_id', auth()->user()->university_id)
            ->byAudience('parents')
            ->latest()
            ->limit(5)
            ->get();

        $upcomingEvents = $parent->getUpcomingEvents();

        // Calculate overall stats
        $overallStats = [
            'children_count' => $children->count(),
            'avg_gpa' => $children->avg('cgpa') ?? 0,
            'avg_attendance' => collect($childrenPerformance)->avg('attendance_rate') ?? 0,
            'total_enrollments' => collect($childrenPerformance)->sum('current_enrollments'),
            'payments_due' => $totalPaymentsDue,
        ];
        $pendingLinks = $parent->childLinks()->where('status', 'pending')->count();

        // Per-child figures from the same services the student portal uses, so both views agree.
        $gpa = app(\App\Services\Academic\GpaCalculator::class);
        $attendanceService = app(\App\Services\Academic\AttendanceService::class);
        $childSummaries = $children->mapWithKeys(function ($child) use ($gpa, $attendanceService, $childrenPerformance) {
            $legacy = collect($childrenPerformance)->first(fn ($p) => $p['student']->id === $child->id);
            $summary = $attendanceService->summary($child);
            $hasLegacyAttendance = \App\Models\Attendance::where('student_id', $child->id)->exists();
            $invoices = \App\Models\Invoice::where('student_id', $child->id)->whereNull('cancelled_at')->get();

            return [$child->id => [
                'cgpa' => $gpa->cgpa($child),
                'attendance' => $summary['percentage'] ?? ($hasLegacyAttendance ? round((float) ($legacy['attendance_rate'] ?? 0), 1) : null),
                'courses' => (int) ($legacy['current_enrollments'] ?? 0),
                'has_invoices' => $invoices->isNotEmpty(),
                'balance' => $invoices->sum(fn ($i) => $i->balance()),
                'recent_results' => $child->getRecentResults(4),
            ]];
        });
        $term = $children->first() ? app(\App\Services\Academic\AcademicCalendar::class)->currentTerm($children->first()->university_id) : null;

        $this->logActivity('viewed_dashboard', 'Parent accessed dashboard');

        return view('dashboard.parent', compact(
            'children',
            'childrenPerformance',
            'overallStats',
            'unreadNotifications',
            'unreadMessages',
            'recentAnnouncements',
            'upcomingEvents'
            , 'pendingLinks',
            'childSummaries',
            'term'
        ));
    }

    public function connectChild()
    {
        $links = $this->getParent()->childLinks()->with('student.user')->latest()->get();
        return view('parent.connect-child', compact('links'));
    }

    public function requestChildLink(Request $request)
    {
        $validated = $request->validate(['student_id' => 'required|string|max:100', 'relationship' => 'nullable|in:' . implode(',', array_keys(ParentChildLink::RELATIONSHIPS))]);
        $parent = $this->getParent();
        $institution = $parent->user->university;
        if (! $institution || ! $institution->allowsParentAccess()) {
            return back()->withErrors(['student_id' => 'Your institution does not offer parent access through this platform.'])->withInput();
        }
        $student = Student::where('student_id', $validated['student_id'])->first();
        // Same message for "not found" and "other institution" so student IDs cannot be probed.
        if (! $student || $student->university_id !== $parent->user->university_id) {
            return back()->withErrors(['student_id' => 'No student at your institution matches that ID.'])->withInput();
        }
        $existing = ParentChildLink::where(['parent_id' => $parent->id, 'student_id' => $student->id])->first();
        if ($existing?->revoked_at && \Illuminate\Support\Carbon::parse($existing->revoked_at)->gt(now()->subDays(30))) {
            return back()->withErrors(['student_id' => 'This student recently withdrew your access. A new request can be sent 30 days after that withdrawal.'])->withInput();
        }
        $link = ParentChildLink::firstOrCreate(
            ['parent_id' => $parent->id, 'student_id' => $student->id],
            ['status' => 'pending', 'requested_at' => now(), 'relationship' => $validated['relationship'] ?? null]
        );
        if ($link->isActive()) return back()->with('success', 'This child is already connected to your account.');
        if ($link->status === 'approved') return back()->with('success', 'The student has approved this request. The institution still needs to verify the relationship before records are shared.');
        if ($institution->parent_access_policy === 'admin_verification') {
            $link->update(['status' => 'pending', 'requested_at' => now(), 'rejected_at' => null, 'relationship' => $validated['relationship'] ?? $link->relationship]);
            $this->notifyVerifiers($institution->id, $link);
            return back()->with('success', 'Request sent. The institution will verify your relationship with this student before any records are shared.');
        }
        if ($link->status === 'pending') {
            if ($link->wasRecentlyCreated) Notification::sendToUser($student->user_id, 'Parent Connection Request', 'A parent account is requesting access to your academic information.', ['type' => 'info', 'category' => 'parent_connection', 'action_url' => route('student.parent-requests'), 'action_text' => 'View Request', 'metadata' => ['link_id' => $link->id, 'status' => 'pending']]);
            return back()->with('success', 'Request sent. The student must approve it and the institution must verify your relationship before any records are shared.');
        }
        $link->update(['status' => 'pending', 'requested_at' => now(), 'approved_at' => null, 'rejected_at' => null]);
        Notification::sendToUser($student->user_id, 'Parent Connection Request', 'A parent account is requesting access to your academic information.', ['type' => 'info', 'category' => 'parent_connection', 'action_url' => route('student.parent-requests'), 'action_text' => 'View Request', 'metadata' => ['link_id' => $link->id, 'status' => 'pending']]);
        return back()->with('success', 'Request sent. The student must approve it and the institution must verify your relationship before any records are shared.');
    }

    /** Tell the institution's administrators that a parent relationship awaits verification. */
    private function notifyVerifiers(int $institutionId, ParentChildLink $link): void
    {
        $admins = \App\Models\User::where('university_id', $institutionId)->where('is_active', true)
            ->whereHas('role', fn ($r) => $r->whereIn('slug', [\App\Models\Role::UNIVERSITY_ADMIN, \App\Models\Role::REGISTRAR]))->pluck('id');
        app(\App\Services\Notifications\Notifier::class)->sendMany($admins, 'parent_connection', 'Parent relationship to verify', 'A parent has asked to be linked to a student. Verify the relationship before records are shared.', ['url' => route('universityadmin.parent-connections'), 'dedupe_key' => "parent-link-verify:{$link->id}:" . $link->requested_at?->timestamp]);
    }

    public function cancelChildLink(ParentChildLink $link)
    {
        $parent = $this->getParent();
        if ($link->parent_id !== $parent->id || $link->status !== 'pending') abort(403);
        $link->delete();
        return back()->with('success', 'Connection request cancelled.');
    }

    public function childPerformance(Student $student)
    {
        $parent = $this->getParent();

        // Verify this student belongs to this parent
        $student = $this->getApprovedChild($parent, $student->id);

        $attendanceStats = $student->getAttendanceStats();
        $recentResults = $student->getRecentResults(10);
        $gradeDistribution = $student->getGradeDistribution();
        $performanceTrend = $student->getPerformanceTrend();
        $currentGPA = $student->getCurrentGPA();
        $performance = app(\App\Services\AcademicPerformanceService::class)->analyze($student);

        // Fees come from the institution's invoices (the current billing module), in its own currency.
        $invoices = \App\Models\Invoice::withoutGlobalScope('institution')
            ->where('student_id', $student->id)
            ->whereNull('cancelled_at')
            ->latest()
            ->get();
        $feeSummary = [
            'billed' => (float) $invoices->sum('total'),
            'paid' => (float) $invoices->sum('amount_paid'),
            'outstanding' => (float) $invoices->sum(fn ($invoice) => $invoice->balance()),
            'overdue' => $invoices->filter->isOverdue()->count(),
            'open' => $invoices->filter(fn ($invoice) => $invoice->balance() > 0)->values(),
        ];
        $currency = strtoupper($student->university?->setting('currency') ?? 'NGN');

        return view('parent.child-performance', compact(
            'student',
            'attendanceStats',
            'recentResults',
            'gradeDistribution',
            'performanceTrend',
            'currentGPA',
            'performance',
            'feeSummary',
            'currency'
        ));
    }

    public function attendanceReports(Request $request)
    {
        $parent = $this->getParent();
        $studentId = $request->get('student_id');

        $children = $parent->students;

        if ($studentId) {
            $student = $this->getApprovedChild($parent, (int) $studentId);
            $attendanceStats = $student->getAttendanceStats();
            $attendance = \App\Models\Attendance::with(['course', 'lecturer.user'])
                ->where('student_id', $student->id)
                ->latest('date')
                ->paginate(30)
                ->withQueryString();

            // Grouped in PHP for database portability (was MySQL-only MONTH()/YEAR()).
            $monthlyAttendance = \App\Models\Attendance::where('student_id', $student->id)
                ->whereYear('date', now()->year)
                ->get(['date', 'status'])
                ->groupBy(fn ($row) => \Illuminate\Support\Carbon::parse($row->date)->month . "|" . $row->status)
                ->map(fn ($group) => (object) [
                    'month' => \Illuminate\Support\Carbon::parse($group->first()->date)->month,
                    'year' => \Illuminate\Support\Carbon::parse($group->first()->date)->year,
                    'status' => $group->first()->status,
                    'count' => $group->count(),
                ])
                ->sortBy('month')
                ->values()
                ->groupBy('month');

            $courseAttendance = \App\Models\Attendance::where('student_id', $student->id)
                ->selectRaw('course_id, status, COUNT(*) as count')
                ->with('course')
                ->groupBy('course_id', 'status')
                ->get()
                ->groupBy('course_id');
        } else {
            $student = null;
            $attendanceStats = null;
            $attendance = collect();
            $monthlyAttendance = [];
            $courseAttendance = [];
        }

        return view('parent.attendance-reports', compact(
            'children',
            'student',
            'attendanceStats',
            'attendance',
            'monthlyAttendance',
            'courseAttendance'
        ));
    }

    public function feeTracking(Request $request)
    {
        $parent = $this->getParent();
        $children = $parent->students;
        $selectedChild = null;

        if ($request->filled('student_id')) {
            $selectedChild = $children->firstWhere('id', (int) $request->student_id);
            if (!$selectedChild) {
                abort(403);
            }
        }

        // Single fee ledger: invoices (including fees imported from the old recorded-payments ledger).
        $ledger = app(\App\Services\Finance\FeeLedger::class);
        $invoiceQuery = $ledger->invoicesFor($selectedChild ? [$selectedChild->id] : $children->pluck('id'))->withoutGlobalScope('institution');
        $payments = (clone $invoiceQuery)
            ->with(['student.user', 'items', 'payments'])
            ->latest()
            ->paginate(20);

        $summary = $ledger->summarize($invoiceQuery->get());

        return view('parent.fee-tracking', compact('payments', 'summary', 'children', 'selectedChild'));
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

        return view('parent.notifications', compact('notifications'));
    }

    public function teacherCommunication(Request $request)
    {
        $parent = $this->getParent();
        $children = $parent->students;

        // Get lecturers for the parent's children
        $lecturerIds = \App\Models\Course::whereIn('id', function ($query) use ($children) {
                $query->select('course_id')
                    ->from('enrollments')
                    ->whereIn('student_id', $children->pluck('id'))
                    ->where('status', 'enrolled');
            })
            ->whereNotNull('lecturer_id')
            ->pluck('lecturer_id')
            ->unique();

        $lecturers = \App\Models\Lecturer::whereIn('id', $lecturerIds)
            ->with('user')
            ->get();

        $selectedLecturerId = $request->get('lecturer_id');
        $messages = collect();

        if ($selectedLecturerId) {
            $lecturer = $lecturers->firstWhere('id', (int) $selectedLecturerId);

            if (!$lecturer) {
                abort(403, 'You do not have access to this lecturer.');
            }

            $lecturerUserId = $lecturer->user_id;
            $messages = Message::where(function ($q) use ($lecturerUserId) {
                $q->where('sender_id', auth()->id())->where('receiver_id', $lecturerUserId);
            })->orWhere(function ($q) use ($lecturerUserId) {
                $q->where('sender_id', $lecturerUserId)->where('receiver_id', auth()->id());
            })
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'asc')
            ->get();

            // Mark messages as read
            Message::where('sender_id', $lecturerUserId)
                ->where('receiver_id', auth()->id())
                ->unread()
                ->update(['is_read' => true, 'read_at' => now()]);
        }

        return view('parent.teacher-communication', compact('lecturers', 'messages', 'selectedLecturerId'));
    }

    public function sendMessage(Request $request)
    {
        $validated = $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string',
        ]);

        $parent = $this->getParent();
        $allowedReceiver = $parent->students()
            ->whereHas('enrollments', function ($query) {
                $query->where('status', 'enrolled');
            })
            ->whereHas('enrollments.course.lecturer', function ($query) use ($validated) {
                $query->where('user_id', $validated['receiver_id']);
            })
            ->exists();

        if (!$allowedReceiver) {
            abort(403, 'You can only message lecturers teaching your children.');
        }

        Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $validated['receiver_id'],
            'subject' => $validated['subject'] ?? null,
            'content' => $validated['content'],
            'type' => 'direct',
        ]);

        Notification::sendToUser($validated['receiver_id'],
            'New message from ' . auth()->user()->name,
            $validated['subject'] ?? 'You have a new message',
            ['type' => 'message']
        );

        return $this->success('Message sent successfully.');
    }

    public function community()
    {
        $discussions = Discussion::active()->visibleTo(auth()->user())
            ->with(['user', 'comments'])
            ->latest()
            ->paginate(15);

        $categories = ['general', 'academic', 'administrative', 'social', 'career', 'help'];

        return view('parent.community', compact('discussions', 'categories'));
    }

    public function profile()
    {
        $parent = $this->getParent();
        return view('parent.profile', compact('parent'));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'occupation' => 'nullable|string|max:255',
            'emergency_contact' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? $user->phone,
            'address' => $validated['address'] ?? $user->address,
        ]);

        if ($user->parent) {
            $user->parent->update([
                'occupation' => $validated['occupation'] ?? $user->parent->occupation,
                'emergency_contact' => $validated['emergency_contact'] ?? $user->parent->emergency_contact,
                'emergency_contact_name' => $validated['emergency_contact_name'] ?? $user->parent->emergency_contact_name,
            ]);
        }

        return $this->success('Profile updated successfully.');
    }

    public function academicProgress(Request $request)
    {
        $parent = $this->getParent();
        $studentId = $request->get('student_id');

        $children = $parent->students;

        if ($studentId) {
            $student = $this->getApprovedChild($parent, (int) $studentId);
            $academicPerformance = app(\App\Services\AcademicPerformanceService::class)->analyze($student);
        } else {
            $student = null;
            $academicPerformance = null;
        }

        return view('parent.academic-progress', compact(
            'children',
            'student',
            'academicPerformance'
        ));
    }
}
