<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Course;
use App\Models\Student;
use App\Models\Lecturer;
use App\Models\ParentModel;
use App\Models\ParentChildLink;
use App\Models\Attendance;
use App\Models\Payment;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use App\Models\Enrollment;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UniversityAdminController extends Controller
{
    private function getUniversityId(): int
    {
        return auth()->user()->university_id;
    }

    public function index()
    {
        $universityId = $this->getUniversityId();

        $stats = [
            'total_students' => Student::where('university_id', $universityId)->count(),
            'active_students' => Student::where('university_id', $universityId)->active()->count(),
            'total_lecturers' => Lecturer::where('university_id', $universityId)->count(),
            'active_lecturers' => Lecturer::where('university_id', $universityId)->active()->count(),
            'total_departments' => Department::where('university_id', $universityId)->active()->count(),
            'total_courses' => Course::where('university_id', $universityId)->active()->count(),
            'today_attendance' => Attendance::whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })->today()->count(),
            'pending_payments' => Payment::whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })->where('status', 'pending')->count(),
            'overdue_payments' => Payment::whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })->where('status', 'overdue')->count(),
        ];

        $recentStudents = Student::with('user')
            ->where('university_id', $universityId)
            ->latest()
            ->limit(8)
            ->get();

        $recentAttendance = Attendance::with(['student.user', 'course'])
            ->whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })
            ->today()
            ->latest()
            ->limit(10)
            ->get();

        $departmentStats = Department::where('university_id', $universityId)
            ->withCount(['students', 'lecturers', 'courses'])
            ->get();

        $monthlyEnrollments = Enrollment::whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })
            ->where('created_at', '>=', now()->subMonths(6))
            ->get(['created_at'])
            ->groupBy(fn ($enrollment) => $enrollment->created_at->format('Y-m'))
            ->map(fn ($group, $month) => (object) ['month' => $month, 'count' => $group->count()])
            ->sortKeys()
            ->values();

        $recentAnnouncements = Announcement::where('university_id', $universityId)
            ->orWhereNull('university_id')
            ->latest()
            ->limit(5)
            ->get();

        $calendar = app(\App\Services\Academic\AcademicCalendar::class);
        $term = $calendar->currentTerm($universityId);
        $registrationOpen = $calendar->registrationOpen($universityId);
        $queues = [
            'registrations' => Enrollment::where('status', 'pending')->whereHas('course', fn ($q) => $q->where('university_id', $universityId))->count(),
            'results' => \App\Models\Result::where('status', 'draft')->where('approval_stage', 'submitted')->whereHas('course', fn ($q) => $q->where('university_id', $universityId))->count(),
            'applications' => \App\Models\AdmissionApplication::where('university_id', $universityId)->whereIn('status', ['submitted', 'under_review'])->count(),
            'payments' => \App\Models\FeePayment::where('university_id', $universityId)->where('status', 'pending')->count(),
        ];
        $hasGradingScale = \App\Models\GradingScale::where('university_id', $universityId)->exists();

        $this->logActivity('viewed_dashboard', 'University Admin accessed dashboard');

        return view('dashboard.university-admin', compact(
            'stats',
            'recentStudents',
            'recentAttendance',
            'departmentStats',
            'monthlyEnrollments',
            'recentAnnouncements',
            'term',
            'registrationOpen',
            'queues',
            'hasGradingScale'
        ));
    }

    public function students(Request $request)
    {
        $universityId = $this->getUniversityId();
        $academicYear = now()->year . '-' . (now()->year + 1);
        $query = Student::with([
                'user',
                'department',
                'enrollments' => fn ($query) => $query->where('status', 'enrolled')
                    ->where('academic_year', $academicYear)
                    ->whereHas('course', fn ($courseQuery) => $courseQuery
                        ->where('university_id', $universityId)
                        ->where('status', 'active'))
                    ->with('course'),
            ])
            ->where('university_id', $universityId);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($outer) => $outer->where('student_id', 'like', "%{$search}%")
                ->orWhereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                }));
        }

        if ($request->filled('department')) {
            $departmentId = Department::where('university_id', $universityId)
                ->whereKey($request->input('department'))
                ->value('id');
            $query->where('department_id', $departmentId ?? 0);
        }

        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        if ($request->filled('course')) {
            $courseId = Course::where('university_id', $universityId)
                ->whereKey($request->input('course'))
                ->value('id');

            $query->whereHas('enrollments', function ($enrollmentQuery) use ($courseId, $academicYear) {
                $enrollmentQuery->where('course_id', $courseId ?? 0)
                    ->where('status', 'enrolled')
                    ->where('academic_year', $academicYear)
                    ->whereColumn('semester', 'students.semester');
            });
        }

        if ($request->filled('status')) {
            $query->where('enrollment_status', $request->status);
        }

        $students = $query->latest()->paginate(20)->withQueryString();
        $departments = Department::where('university_id', $universityId)->active()->get();
        $courses = Course::where('university_id', $universityId)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return view('admin.students.index', compact('students', 'departments', 'courses'));
    }

    public function storeStudent(Request $request)
    {
        $universityId = $this->getUniversityId();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('university_id', $universityId)),
            ],
            'year' => 'required|in:1,2,3,4,5,6',
            'semester' => 'required|in:1,2,3',
            'enrollment_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'date_of_birth' => 'nullable|date',
        ]);

        DB::transaction(function () use ($validated, $universityId) {
            $studentRole = \App\Models\Role::where('slug', 'student')->firstOrFail();

            $user = User::create([
                'role_id' => $studentRole->id,
                'university_id' => $universityId,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'department_id' => $validated['department_id'],
                'password' => Hash::make($validated['password']),
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
            ]);

            Student::create([
                'user_id' => $user->id,
                'university_id' => $universityId,
                'student_id' => $this->nextIdentifier('STU', Student::class, 'student_id'),
                'department_id' => $validated['department_id'],
                'year' => $validated['year'],
                'semester' => $validated['semester'],
                'enrollment_date' => $validated['enrollment_date'] ?? now(),
            ]);
        }, 5);

        return $this->success('Student created successfully.', 'universityadmin.students');
    }

    public function lecturers(Request $request)
    {
        $universityId = $this->getUniversityId();
        $query = Lecturer::with(['user', 'department'])
            ->where('university_id', $universityId);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department')) {
            $query->where('department_id', $request->department);
        }

        $lecturers = $query->latest()->paginate(20)->withQueryString();
        $departments = Department::where('university_id', $universityId)->active()->get();

        return view('admin.lecturers.index', compact('lecturers', 'departments'));
    }

    public function storeLecturer(Request $request)
    {
        $universityId = $this->getUniversityId();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('university_id', $universityId)),
            ],
            'qualification' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'employment_type' => 'required|in:full_time,part_time,visiting,contract',
            'joining_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
        ]);

        DB::transaction(function () use ($validated, $universityId) {
            $lecturerRole = \App\Models\Role::where('slug', 'lecturer')->firstOrFail();

            $user = User::create([
                'role_id' => $lecturerRole->id,
                'university_id' => $universityId,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'department_id' => $validated['department_id'],
                'password' => Hash::make($validated['password']),
                'gender' => $validated['gender'] ?? null,
            ]);

            Lecturer::create([
                'user_id' => $user->id,
                'university_id' => $universityId,
                'employee_id' => $this->nextIdentifier('STAFF', Lecturer::class, 'employee_id'),
                'department_id' => $validated['department_id'],
                'qualification' => $validated['qualification'] ?? null,
                'specialization' => $validated['specialization'] ?? null,
                'employment_type' => $validated['employment_type'],
                'joining_date' => $validated['joining_date'] ?? now(),
            ]);
        }, 5);

        return $this->success('Lecturer created successfully.', 'universityadmin.lecturers');
    }

    public function departments(Request $request)
    {
        $universityId = $this->getUniversityId();
        $departments = Department::where('university_id', $universityId)
            ->withCount(['students', 'lecturers', 'courses'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.departments.index', compact('departments'));
    }

    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('departments', 'code')->where(fn ($query) => $query->where('university_id', $this->getUniversityId()))],
            'description' => 'nullable|string',
            'head_name' => 'nullable|string|max:255',
        ]);

        Department::create([
            ...$validated,
            'university_id' => $this->getUniversityId(),
        ]);

        return $this->success('Department created successfully.', 'universityadmin.departments');
    }

    public function courses(Request $request)
    {
        $universityId = $this->getUniversityId();
        $query = Course::with(['department', 'lecturer.user'])
            ->where('university_id', $universityId);

        if ($request->filled('department')) {
            $query->where('department_id', $request->department);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $courses = $query->latest()->paginate(20)->withQueryString();
        $departments = Department::where('university_id', $universityId)->active()->get();
        $lecturers = Lecturer::where('university_id', $universityId)->active()->get();
        $programmes = \App\Models\Programme::where('university_id', $universityId)->orderBy('name')->get();

        return view('admin.courses.index', compact('courses', 'departments', 'lecturers', 'programmes'));
    }

    public function storeCourse(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('courses', 'code')->where(fn ($query) => $query->where('university_id', $this->getUniversityId()))],
            'description' => 'nullable|string',
            'department_id' => 'required|exists:departments,id',
            'lecturer_id' => 'nullable|exists:lecturers,id',
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'credits' => 'required|integer|min:1|max:20',
            'year' => 'required|in:1,2,3,4,5,6',
            'semester' => 'required|in:1,2,3',
            'type' => 'required|in:core,elective,practical,theory',
            'hours_per_week' => 'required|integer|min:1|max:40',
            'max_students' => 'nullable|integer|min:1',
            'programme_id' => ['nullable', 'integer', Rule::exists('programmes', 'id')->where('university_id', $this->getUniversityId())],
        ]);

        abort_unless(Department::whereKey($validated['department_id'])->where('university_id', $this->getUniversityId())->exists(), 422);
        if (!empty($validated['lecturer_id'])) abort_unless(Lecturer::whereKey($validated['lecturer_id'])->where('university_id', $this->getUniversityId())->exists(), 422);

        Course::create([
            ...$validated,
            'university_id' => $this->getUniversityId(),
            'status' => 'active',
        ]);

        return $this->success('Course created successfully.', 'universityadmin.courses');
    }

    public function editCourse(Course $course)
    {
        abort_unless($course->university_id === $this->getUniversityId(), 403);
        return view('admin.courses.edit', [
            'course' => $course->load('department'),
            'departments' => Department::where('university_id', $this->getUniversityId())->active()->get(),
            'lecturers' => Lecturer::where('university_id', $this->getUniversityId())->active()->with('user')->get(),
        ]);
    }

    public function updateCourse(Request $request, Course $course)
    {
        abort_unless($course->university_id === $this->getUniversityId(), 403);
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'code' => ['required', 'string', 'max:50', Rule::unique('courses', 'code')->where(fn ($query) => $query->where('university_id', $this->getUniversityId()))->ignore($course->id)], 'description' => 'nullable|string',
            'department_id' => 'required|exists:departments,id', 'lecturer_id' => 'nullable|exists:lecturers,id',
            'credits' => 'required|integer|min:1|max:20', 'year' => 'required|in:1,2,3,4,5,6',
            'semester' => 'required|in:1,2,3', 'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'type' => 'required|in:core,elective,practical,theory', 'hours_per_week' => 'required|integer|min:1|max:40',
            'max_students' => 'nullable|integer|min:1', 'status' => 'required|in:active,inactive,upcoming,completed',
        ]);
        abort_unless(Department::whereKey($validated['department_id'])->where('university_id', $this->getUniversityId())->exists(), 422);
        if (!empty($validated['lecturer_id'])) abort_unless(Lecturer::whereKey($validated['lecturer_id'])->where('university_id', $this->getUniversityId())->exists(), 422);
        $course->update($validated);
        return $this->success('Course updated successfully.', 'universityadmin.courses');
    }

    public function attendanceOverview(Request $request)
    {
        $universityId = $this->getUniversityId();
        $query = Attendance::with(['student.user', 'course', 'lecturer.user'])
            ->whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })
            ->whereHas('course', fn ($q) => $q->where('university_id', $universityId));

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        } else {
            $query->today();
        }

        if ($request->filled('course')) {
            $query->where('course_id', $request->course);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendance = $query->latest('date')->paginate(30)->withQueryString();
        $courses = Course::where('university_id', $universityId)->active()->get();

        $stats = [
            'present' => (clone $query)->where('status', 'present')->count(),
            'absent' => (clone $query)->where('status', 'absent')->count(),
            'late' => (clone $query)->where('status', 'late')->count(),
            'excused' => (clone $query)->where('status', 'excused')->count(),
        ];

        return view('admin.attendance.index', compact('attendance', 'courses', 'stats'));
    }

    public function paymentOverview(Request $request)
    {
        $universityId = $this->getUniversityId();
        $query = Payment::with(['student.user'])
            ->whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            });

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('student_id')) $query->where('student_id', $request->student_id);
        if ($request->filled('academic_year')) $query->where('academic_year', $request->academic_year);

        $payments = $query->latest()->paginate(20)->withQueryString();

        $allPayments = (clone $query)->get();
        $calculation = app(\App\Services\PaymentCalculationService::class)->summarize($allPayments);
        $summary = [
            'total_due' => $calculation['total_due'],
            'total_paid' => $calculation['total_paid'],
            'total_pending' => $allPayments->filter(fn ($payment) => $payment->calculation()['status'] === 'pending')->sum(fn ($payment) => $payment->calculation()['balance']),
            'total_overdue' => $allPayments->filter(fn ($payment) => $payment->isOverdue())->sum(fn ($payment) => $payment->calculation()['balance']),
        ];

        $students = Student::with('user')->where('university_id', $universityId)->whereHas('user', fn ($q) => $q->where('is_active', true))->orderBy('student_id')->get();
        return view('admin.payments.index', compact('payments', 'summary', 'students'));
    }

    public function createPayment()
    {
        $students = Student::with('user')->where('university_id', $this->getUniversityId())
            ->whereHas('user', fn ($query) => $query->where('is_active', true))->orderBy('student_id')->get();
        return view('admin.payments.create', compact('students'));
    }

    public function storePayment(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'semester' => 'required|in:1,2,3',
            'type' => 'required|in:tuition,hostel,library,exam,miscellaneous,scholarship,refund',
            'amount' => 'required|numeric|min:0.01',
            'paid_amount' => 'required|numeric|min:0',
            'reference_number' => 'nullable|string|max:100|unique:payments,reference_number',
            'paid_date' => 'nullable|date',
            'payment_method' => 'nullable|string|max:100',
            'due_date' => 'nullable|date',
            'description' => 'nullable|string',
        ]);

        $student = Student::whereKey($validated['student_id'])->where('university_id', $this->getUniversityId())->firstOrFail();
        $hasAcademicEnrollment = Enrollment::where('student_id', $student->id)
            ->where('status', 'enrolled')
            ->where('semester', $validated['semester'])
            ->where('academic_year', $validated['academic_year'])
            ->exists();

        if (!$hasAcademicEnrollment) {
            return back()->withErrors([
                'semester' => 'The selected semester and academic session are not an active enrollment for this student.',
                'academic_year' => 'The selected semester and academic session are not an active enrollment for this student.',
            ])->withInput();
        }

        if ((float) $validated['paid_amount'] > (float) $validated['amount']) {
            return back()->withErrors(['paid_amount' => 'Amount paid cannot exceed the fee amount.'])->withInput();
        }
        $amount = (float) $validated['amount'];
        $paid = (float) $validated['paid_amount'];
        $calculation = app(\App\Services\PaymentCalculationService::class)->calculate($amount, $paid, $validated['due_date'] ?? null);
        $reference = $validated['reference_number'] ?? $this->nextPaymentReference();

        Payment::create([
            'student_id' => $student->id, 'transaction_id' => $this->nextTransactionId(),
            'reference_number' => $reference, 'type' => $validated['type'], 'amount' => $amount,
            'paid_amount' => $paid, 'balance' => $calculation['balance'], 'status' => $calculation['status'],
            'semester' => $validated['semester'], 'academic_year' => $validated['academic_year'],
            'paid_date' => $validated['paid_date'] ?? ($paid > 0 ? now()->toDateString() : null),
            'due_date' => $validated['due_date'] ?? null, 'payment_method' => $validated['payment_method'] ?? null,
            'description' => $validated['description'] ?? 'Recorded Payment',
        ]);
        return $this->success('Recorded payment saved successfully.', 'universityadmin.payments');
    }

    private function nextPaymentReference(): string
    {
        $year = now()->year; $number = Payment::where('reference_number', 'like', "PAY-{$year}-%")->count() + 1;
        do { $reference = sprintf('PAY-%d-%06d', $year, $number++); } while (Payment::where('reference_number', $reference)->exists());
        return $reference;
    }

    private function nextTransactionId(): string
    {
        do { $transaction = 'REC-' . strtoupper(substr((string) Str::uuid(), 0, 12)); } while (Payment::where('transaction_id', $transaction)->exists());
        return $transaction;
    }

    public function announcements(Request $request)
    {
        $universityId = $this->getUniversityId();
        $announcements = Announcement::forUniversity($universityId)
            ->with('user')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.announcements.index', compact('announcements'));
    }

    public function storeAnnouncement(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:10000',
            'type' => 'required|in:general,academic,administrative,event,urgent',
            'target_audience' => 'required|in:all,students,parents,lecturers,admin',
            'priority' => 'required|in:low,normal,high,urgent',
            'status' => 'required|in:draft,published,archived',
            'publish_at' => 'nullable|date',
            // `after:publish_at` failed whenever no publish date was given.
            'expires_at' => 'nullable|date|after:' . ($request->filled('publish_at') ? 'publish_at' : 'today'),
            'is_featured' => 'boolean',
        ]);

        Announcement::create([
            ...$validated,
            'user_id' => auth()->id(),
            'university_id' => $this->getUniversityId(),
            'is_featured' => $request->boolean('is_featured', false),
            // Public news only when explicitly chosen and addressed to everyone.
            'is_public' => $request->boolean('is_public') && $validated['target_audience'] === 'all',
        ]);

        if ($validated['status'] === 'published') {
            $this->sendAnnouncementNotifications($validated);
        }

        return $this->success('Announcement created successfully.', 'universityadmin.announcements');
    }

    private function sendAnnouncementNotifications(array $data): void
    {
        $audience = $data['target_audience'];
        $roleMap = [
            'students' => 'student',
            'parents' => 'parent',
            'lecturers' => 'lecturer',
            'admin' => 'university-admin',
        ];

        if ($audience === 'all') {
            $users = User::where('university_id', $this->getUniversityId())->active()->get();
        } else {
            $roleSlug = $roleMap[$audience] ?? null;
            $users = $roleSlug 
                ? User::byRole($roleSlug)->where('university_id', $this->getUniversityId())->active()->get()
                : collect();
        }

        foreach ($users as $user) {
            Notification::sendToUser($user->id, $data['title'], $data['content'], [
                'type' => $data['priority'] === 'urgent' ? 'danger' : 'info',
                'category' => 'announcement',
            ]);
        }
    }

    public function courseAllocation(Request $request)
    {
        $universityId = $this->getUniversityId();
        $courses = Course::where('university_id', $universityId)
            ->with(['department', 'lecturer.user', 'enrollments'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $lecturers = Lecturer::where('university_id', $universityId)->active()->get();

        return view('admin.courses.allocation', compact('courses', 'lecturers'));
    }

    public function assignLecturer(Request $request, Course $course)
    {
        $validated = $request->validate([
            'lecturer_id' => 'nullable|exists:lecturers,id',
        ]);

        if ($course->university_id !== $this->getUniversityId()) {
            abort(403);
        }

        if ($validated['lecturer_id']) {
            $lecturer = Lecturer::whereKey($validated['lecturer_id'])
                ->where('university_id', $this->getUniversityId())
                ->firstOrFail();
            $course->update(['lecturer_id' => $lecturer->id]);
        } else {
            $course->update(['lecturer_id' => null]);
        }

        return $this->success('Lecturer assigned successfully.');
    }

    // Timetable management moved to App\Http\Controllers\Academic\TimetableController.

    private function nextIdentifier(string $prefix, string $model, string $column): string
    {
        $year = now()->year;
        $number = $model::where($column, 'like', $prefix . '-' . $year . '-%')->count() + 1;
        do {
            $identifier = sprintf('%s-%d-%06d', $prefix, $year, $number++);
        } while ($model::where($column, $identifier)->exists());
        return $identifier;
    }

    public function communications()
    {
        $universityId = $this->getUniversityId();
        $parents = ParentModel::with(['user', 'students.user'])
            ->whereHas('students', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })
            ->latest()
            ->paginate(20);

        return view('admin.communications.index', compact('parents'));
    }

    public function parentConnections(Request $request)
    {
        $universityId = $this->getUniversityId();
        $parentSearch = trim((string) $request->input('parent_search'));
        $studentSearch = trim((string) $request->input('student_search'));

        $parents = ParentModel::with('user')
            ->whereHas('user', fn ($query) => $query->where('university_id', $universityId))
            ->when($parentSearch, fn ($query) => $query->where(function ($query) use ($parentSearch) {
                $query->where('parent_id', 'like', "%{$parentSearch}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', "%{$parentSearch}%")
                        ->orWhere('email', 'like', "%{$parentSearch}%"));
            }))
            ->orderBy('parent_id')
            ->limit(100)
            ->get();

        $students = Student::with(['user', 'department'])
            ->where('university_id', $universityId)
            ->when($studentSearch, fn ($query) => $query->where(function ($query) use ($studentSearch) {
                $query->where('student_id', 'like', "%{$studentSearch}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', "%{$studentSearch}%")
                        ->orWhere('email', 'like', "%{$studentSearch}%"));
            }))
            ->orderBy('student_id')
            ->limit(100)
            ->get();

        $linkScope = fn ($q) => $q->whereHas('student', fn ($s) => $s->where('university_id', $universityId));
        $pending = ParentChildLink::with(['parent.user', 'student.user'])->where($linkScope)
            ->whereNull('verified_at')->whereNull('revoked_at')->whereIn('status', ['pending', 'approved'])
            ->latest('requested_at')->get();
        $active = ParentChildLink::with(['parent.user', 'student.user', 'verifier'])->where($linkScope)->active()->latest('verified_at')->limit(100)->get();
        $policy = auth()->user()->university?->parent_access_policy;

        return view('admin.parent-connections.index', compact('parents', 'students', 'parentSearch', 'studentSearch', 'pending', 'active', 'policy'));
    }

    /** Verify a parent's relationship to a student. Data is shared only once the link is also approved. */
    public function verifyParentLink(ParentChildLink $link)
    {
        abort_unless($link->student && (int) $link->student->university_id === $this->getUniversityId(), 404);
        abort_if($link->revoked_at !== null || $link->status === 'rejected', 422, 'This request was withdrawn or rejected.');
        $policy = auth()->user()->university?->parent_access_policy;
        $data = ['verified_at' => now(), 'verified_by' => auth()->id()];
        if ($policy === 'admin_verification') {
            $data += ['status' => 'approved', 'approved_at' => $link->approved_at ?? now()];
        }
        $link->update($data);
        $message = $link->fresh()->isActive()
            ? "Your connection to {$link->student->user->name} has been verified. You can now see their records."
            : 'The institution verified your relationship. The student still needs to approve your request.';
        Notification::sendToUser($link->parent->user_id, 'Parent relationship verified', $message, ['type' => 'success', 'category' => 'parent_connection']);
        $this->logActivity('parent_link_verified', "Verified parent {$link->parent_id} for student {$link->student_id}", ParentChildLink::class, $link->id);

        return back()->with('success', 'Relationship verified.');
    }

    public function rejectParentLink(Request $request, ParentChildLink $link)
    {
        abort_unless($link->student && (int) $link->student->university_id === $this->getUniversityId(), 404);
        $request->validate(['reason' => 'required|string|max:500']);
        $link->update(['status' => 'rejected', 'rejected_at' => now(), 'verified_at' => null, 'verified_by' => null]);
        Notification::sendToUser($link->parent->user_id, 'Parent link not verified', 'The institution could not verify your relationship: ' . $request->input('reason'), ['type' => 'warning', 'category' => 'parent_connection']);
        $this->logActivity('parent_link_rejected', "Rejected parent {$link->parent_id} for student {$link->student_id}: " . $request->input('reason'), ParentChildLink::class, $link->id);

        return back()->with('success', 'Request rejected and the parent informed.');
    }

    /** End an active link (for example a court order or a guardian change). */
    public function revokeParentLink(Request $request, ParentChildLink $link)
    {
        abort_unless($link->student && (int) $link->student->university_id === $this->getUniversityId(), 404);
        $request->validate(['reason' => 'required|string|max:500']);
        $link->update(['status' => 'rejected', 'revoked_at' => now(), 'verified_at' => null, 'verified_by' => null]);
        $this->logActivity('parent_link_revoked', "Revoked parent {$link->parent_id} for student {$link->student_id}: " . $request->input('reason'), ParentChildLink::class, $link->id);

        return back()->with('success', 'Parent access ended.');
    }

    public function storeParentConnection(Request $request)
    {
        $universityId = $this->getUniversityId();
        $validated = $request->validate([
            'parent_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
        ]);

        $parent = ParentModel::with('user')
            ->whereKey($validated['parent_id'])
            ->whereHas('user', fn ($query) => $query->where('university_id', $universityId)->whereHas('role', fn ($role) => $role->where('slug', 'parent')))
            ->first();
        $student = Student::with('user')->whereKey($validated['student_id'])->where('university_id', $universityId)->first();

        if (!$parent || !$student) {
            return back()->withInput()->withErrors(['connection' => 'Select a valid parent and student from your university.']);
        }

        $link = ParentChildLink::firstOrNew([
            'parent_id' => $parent->id,
            'student_id' => $student->id,
        ]);

        if ($link->exists && $link->isActive()) {
            return back()->with('success', 'This parent and student are already connected.');
        }

        // An administrator creating the link is also verifying the relationship.
        $data = [
            'status' => 'approved',
            'requested_at' => $link->requested_at ?? now(),
            'approved_at' => now(),
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'revoked_at' => null,
        ];
        if (Schema::hasColumn('parent_child_links', 'rejected_at')) {
            $data['rejected_at'] = null;
        }
        $link->fill($data)->save();

        Notification::sendToUser($parent->user_id, 'Parent Connection Approved', "Your account is now connected to {$student->user->name} by a university administrator.", ['type' => 'success', 'category' => 'academic']);
        Notification::sendToUser($student->user_id, 'Parent Connection Updated', "Your student account is now connected to {$parent->user->name} by a university administrator.", ['type' => 'info', 'category' => 'academic']);
        $this->logActivity('created', "Manually connected parent {$parent->id} to student {$student->id}", ParentChildLink::class, $link->id);

        return back()->with('success', 'Parent and student connected successfully.');
    }
}
