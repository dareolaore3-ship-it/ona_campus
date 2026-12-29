<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Dashboard\SuperAdminController;
use App\Http\Controllers\Dashboard\UniversityAdminController;
use App\Http\Controllers\Dashboard\LecturerController;
use App\Http\Controllers\Dashboard\StudentController;
use App\Http\Controllers\Dashboard\ParentController;
use App\Http\Controllers\Dashboard\AiInsightController;
use App\Http\Controllers\Community\CommunityController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Dashboard\OfficerDashboardController;
use App\Http\Controllers\GoogleGmailOAuthController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\InstitutionPublicController;
use App\Http\Controllers\Dashboard\InstitutionSettingsController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/about', [LandingController::class, 'about'])->name('about');
Route::get('/features', [LandingController::class, 'features'])->name('features');
Route::get('/contact', [LandingController::class, 'contact'])->name('contact');
Route::post('/institutions/{slug}/enquiries', [InstitutionPublicController::class, 'enquire'])->middleware('throttle:public-forms')->name('institutions.enquire');
Route::post('/contact', [LandingController::class, 'sendContact'])->middleware('throttle:public-forms')->name('contact.send');
Route::get('/pricing', [LandingController::class, 'pricing'])->name('pricing');
Route::get('/privacy', [LandingController::class, 'privacy'])->name('privacy');
Route::get('/terms', [LandingController::class, 'terms'])->name('terms');
Route::get('/institutions/{slug}', [InstitutionPublicController::class, 'show'])->name('institutions.show');
Route::controller(\App\Http\Controllers\InstitutionSiteController::class)->prefix('/institutions/{slug}')->name('institutions.')->group(function () {
    Route::get('/academics', 'academics')->name('academics');
    Route::get('/admissions', 'admissions')->name('admissions');
    Route::get('/news', 'news')->name('news');
    Route::get('/news/{post}', 'post')->name('post');
    Route::get('/events', 'events')->name('events');
    Route::get('/campus-life', 'campusLife')->name('campus-life');
    Route::get('/gallery', 'gallery')->name('gallery');
    Route::get('/contact', 'contact')->name('contact');
});

// Connecting the platform's Gmail sender is a platform-administration action.
// (Previously public: anyone could start the flow and plant their own refresh token.)
Route::middleware(['auth', 'role:super-admin'])->group(function () {
    Route::get('/auth/google', [GoogleGmailOAuthController::class, 'redirect'])->name('google.oauth.redirect');
    Route::get('/auth/google/callback', [GoogleGmailOAuthController::class, 'callback'])->name('google.oauth.callback');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:registration')->name('register.submit');
    Route::get('/register/lecturer', [RegisterController::class, 'showLecturerRegistration'])->name('register.lecturer');
    Route::post('/register/lecturer', [RegisterController::class, 'registerLecturer'])->name('register.lecturer.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/export', [ProfileController::class, 'export'])->middleware('throttle:6,1')->name('profile.export');
});

/*
|--------------------------------------------------------------------------
| Super Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:super-admin'])
    ->prefix('super-admin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminController::class, 'index'])->name('dashboard');
        
        // Universities Management
        Route::get('/universities', [SuperAdminController::class, 'universities'])->name('universities');
        Route::get('/universities/create', [SuperAdminController::class, 'createUniversity'])->name('universities.create');
        Route::post('/universities', [SuperAdminController::class, 'storeUniversity'])->name('universities.store');
        Route::get('/universities/{university}/edit', [SuperAdminController::class, 'editUniversity'])->name('universities.edit');
        Route::put('/universities/{university}', [SuperAdminController::class, 'updateUniversity'])->name('universities.update');
        Route::delete('/universities/{university}', [SuperAdminController::class, 'destroyUniversity'])->name('universities.destroy');
        Route::get('/universities/{university}/setup', [\App\Http\Controllers\SuperAdmin\InstitutionSetupController::class, 'show'])->name('universities.setup');
        Route::post('/universities/{university}/grading', [\App\Http\Controllers\SuperAdmin\InstitutionSetupController::class, 'storeScale'])->name('universities.grading.store');
        Route::post('/universities/{university}/grading/{scale}/default', [\App\Http\Controllers\SuperAdmin\InstitutionSetupController::class, 'makeDefault'])->whereNumber('scale')->name('universities.grading.default');
        Route::put('/universities/{university}/settings', [\App\Http\Controllers\SuperAdmin\InstitutionSetupController::class, 'updateSettings'])->name('universities.settings.update');
        
        // Users Management
        Route::get('/users', [SuperAdminController::class, 'users'])->name('users');
        Route::post('/users/{user}/toggle-status', [SuperAdminController::class, 'toggleUserStatus'])->name('users.toggle-status');
        
        // Activity Logs
        Route::get('/activity-logs', [SuperAdminController::class, 'activityLogs'])->name('activity-logs');
        
        // Settings
        Route::get('/settings', [SuperAdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [SuperAdminController::class, 'updateSettings'])->name('settings.update');
        
        // Reports
        Route::get('/reports', [SuperAdminController::class, 'reports'])->name('reports');

        // Platform enquiries (contact form submissions not addressed to an institution)
        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries');
        Route::post('/enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus'])->name('enquiries.status');
    });

/*
|--------------------------------------------------------------------------
| University Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:university-admin'])
    ->prefix('admin')
    ->name('universityadmin.')
    ->group(function () {
        Route::get('/dashboard', [UniversityAdminController::class, 'index'])->name('dashboard');
        
        // Students
        Route::get('/students', [UniversityAdminController::class, 'students'])->name('students');
        Route::post('/students', [UniversityAdminController::class, 'storeStudent'])->name('students.store');
        
        // Lecturers
        Route::get('/lecturers', [UniversityAdminController::class, 'lecturers'])->name('lecturers');
        Route::post('/lecturers', [UniversityAdminController::class, 'storeLecturer'])->name('lecturers.store');
        
        // Departments
        Route::get('/departments', [UniversityAdminController::class, 'departments'])->name('departments');
        Route::post('/departments', [UniversityAdminController::class, 'storeDepartment'])->name('departments.store');
        
        // Courses
        Route::get('/courses', [UniversityAdminController::class, 'courses'])->name('courses');
        Route::post('/courses', [UniversityAdminController::class, 'storeCourse'])->name('courses.store');
        Route::get('/courses/{course}/edit', [UniversityAdminController::class, 'editCourse'])->name('courses.edit');
        Route::put('/courses/{course}', [UniversityAdminController::class, 'updateCourse'])->name('courses.update');
        Route::get('/course-allocation', [UniversityAdminController::class, 'courseAllocation'])->name('courses.allocation');
        Route::post('/courses/{course}/assign-lecturer', [UniversityAdminController::class, 'assignLecturer'])->name('courses.assign-lecturer');
        
        // Attendance
        Route::get('/attendance', [UniversityAdminController::class, 'attendanceOverview'])->name('attendance');

        // Timetable
        Route::get('/timetable', [\App\Http\Controllers\Academic\TimetableController::class, 'index'])->name('timetable');
        Route::post('/timetable', [\App\Http\Controllers\Academic\TimetableController::class, 'store'])->name('timetable.store');
        Route::get('/timetable/{timetable}/edit', [\App\Http\Controllers\Academic\TimetableController::class, 'edit'])->name('timetable.edit');
        Route::put('/timetable/{timetable}', [\App\Http\Controllers\Academic\TimetableController::class, 'update'])->name('timetable.update');
        Route::delete('/timetable/{timetable}', [\App\Http\Controllers\Academic\TimetableController::class, 'destroy'])->name('timetable.destroy');
        
        // Payments
        Route::get('/payments', [UniversityAdminController::class, 'paymentOverview'])->name('payments');
        Route::get('/payments/create', [UniversityAdminController::class, 'createPayment'])->name('payments.create');
        Route::post('/payments', [UniversityAdminController::class, 'storePayment'])->name('payments.store');
        
        // Announcements
        Route::get('/announcements', [UniversityAdminController::class, 'announcements'])->name('announcements');
        Route::post('/announcements', [UniversityAdminController::class, 'storeAnnouncement'])->name('announcements.store');
        
        // Communications
        Route::get('/communications', [UniversityAdminController::class, 'communications'])->name('communications');

        // Parent–Student connections
        Route::get('/parent-connections', [UniversityAdminController::class, 'parentConnections'])->name('parent-connections');
        Route::post('/parent-connections', [UniversityAdminController::class, 'storeParentConnection'])->name('parent-connections.store');
        Route::post('/parent-links/{link}/verify', [UniversityAdminController::class, 'verifyParentLink'])->name('parent-links.verify');
        Route::post('/parent-links/{link}/reject', [UniversityAdminController::class, 'rejectParentLink'])->name('parent-links.reject');
        Route::post('/parent-links/{link}/revoke', [UniversityAdminController::class, 'revokeParentLink'])->name('parent-links.revoke');

        // Events
        Route::get('/events', [EventController::class, 'adminIndex'])->name('events');
        Route::post('/events', [EventController::class, 'store'])->name('events.store');
        Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

        // Institution profile, public page and parent-access policy
        Route::get('/institution', [InstitutionSettingsController::class, 'edit'])->name('institution.edit');
        Route::put('/institution', [InstitutionSettingsController::class, 'update'])->name('institution.update');

        // Enquiries sent to this institution through its public page
        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries');
        Route::post('/enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus'])->name('enquiries.status');
    });

/*
|--------------------------------------------------------------------------
| Lecturer Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:lecturer'])
    ->prefix('lecturer')
    ->name('lecturer.')
    ->group(function () {
        Route::get('/dashboard', [LecturerController::class, 'index'])->name('dashboard');
        
        // Courses
        Route::get('/courses', [LecturerController::class, 'courses'])->name('courses');
        Route::get('/courses/{course}/students', [LecturerController::class, 'courseStudents'])->name('courses.students');
        
        // Results
        Route::get('/results', [LecturerController::class, 'results'])->name('results');
        Route::post('/results', [LecturerController::class, 'uploadResults'])->name('results.store');
        Route::post('/results/publish', [LecturerController::class, 'publishResults'])->name('results.publish');
        
        // Attendance
        Route::get('/attendance', [LecturerController::class, 'attendance'])->name('attendance');
        Route::post('/attendance', [LecturerController::class, 'markAttendance'])->name('attendance.store');
        Route::get('/timetable', [LecturerController::class, 'timetable'])->name('timetable');
        
        // Student Performance
        Route::get('/students/{student}/performance', [LecturerController::class, 'studentPerformance'])->name('students.performance');
        
        // Messages
        Route::get('/messages', [LecturerController::class, 'messages'])->name('messages');
        Route::post('/messages', [LecturerController::class, 'sendMessage'])->name('messages.send');
    });

/*
|--------------------------------------------------------------------------
| Student Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', [StudentController::class, 'index'])->name('dashboard');
        
        // Courses
        Route::get('/courses', [StudentController::class, 'courses'])->name('courses');
        Route::post('/courses/enroll', [StudentController::class, 'enrollCourse'])->name('courses.enroll');
        Route::post('/enrollments/{enrollment}/drop', [StudentController::class, 'dropCourse'])->name('enrollments.drop');
        
        // Attendance
        Route::get('/attendance', [StudentController::class, 'attendance'])->name('attendance');
        
        // Results
        Route::get('/results', [StudentController::class, 'results'])->name('results');
        
        // Timetable
        Route::get('/timetable', [StudentController::class, 'timetable'])->name('timetable');
        Route::get('/parent-requests', [StudentController::class, 'parentRequests'])->name('parent-requests');
        Route::post('/parent-requests/{link}/approve', [StudentController::class, 'approveParentRequest'])->name('parent-requests.approve');
        Route::post('/parent-requests/{link}/reject', [StudentController::class, 'rejectParentRequest'])->name('parent-requests.reject');
        Route::post('/parent-requests/{link}/revoke', [StudentController::class, 'revokeParentAccess'])->name('parent-requests.revoke');
        
        // Payments
        Route::get('/payments', [StudentController::class, 'payments'])->name('payments');
        
        // Profile
        Route::get('/profile', [StudentController::class, 'profile'])->name('profile');
        Route::put('/profile', [StudentController::class, 'updateProfile'])->name('profile.update');
        Route::put('/change-password', [StudentController::class, 'changePassword'])->name('password.change');
        
        // Notifications
        Route::get('/notifications', [StudentController::class, 'notifications'])->name('notifications');
        Route::get('/notifications/{notification}/open', function (\App\Models\Notification $notification) {
            abort_unless($notification->user_id === auth()->id(), 403);
            $notification->markAsRead();
            return redirect($notification->action_url ?: route('student.parent-requests'));
        })->name('notifications.open');
        
        // Community
        Route::get('/community', [StudentController::class, 'community'])->name('community');
        
        // GPA Analytics
        Route::get('/gpa-analytics', [StudentController::class, 'gpaAnalytics'])->name('gpa-analytics');
    });

/*
|--------------------------------------------------------------------------
| Parent Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:parent'])
    ->prefix('parent')
    ->name('parent.')
    ->group(function () {
        Route::get('/dashboard', [ParentController::class, 'index'])->name('dashboard');
        Route::get('/connect-child', [ParentController::class, 'connectChild'])->name('connect-child');
        Route::post('/connect-child', [ParentController::class, 'requestChildLink'])->name('connect-child.store');
        Route::delete('/connect-child/{link}', [ParentController::class, 'cancelChildLink'])->name('connect-child.cancel');
        
        // Child Performance
        Route::get('/children/{student}/performance', [ParentController::class, 'childPerformance'])->name('children.performance');
        
        // Attendance Reports
        Route::get('/attendance-reports', [ParentController::class, 'attendanceReports'])->name('attendance-reports');
        
        // Fee Tracking
        Route::get('/fee-tracking', [ParentController::class, 'feeTracking'])->name('fee-tracking');
        
        // Notifications
        Route::get('/notifications', [ParentController::class, 'notifications'])->name('notifications');
        
        // Teacher Communication
        Route::get('/teacher-communication', [ParentController::class, 'teacherCommunication'])->name('teacher-communication');
        Route::post('/teacher-communication', [ParentController::class, 'sendMessage'])->name('teacher-communication.send');
        
        // Community
        Route::get('/community', [ParentController::class, 'community'])->name('community');
        
        // Profile
        Route::get('/profile', [ParentController::class, 'profile'])->name('profile');
        Route::put('/profile', [ParentController::class, 'updateProfile'])->name('profile.update');
        
        // Academic Progress
        Route::get('/academic-progress', [ParentController::class, 'academicProgress'])->name('academic-progress');
        Route::get('/academic-report', [ParentController::class, 'academicReport'])->name('academic-report');
        Route::post('/academic-report/send', [ParentController::class, 'sendAcademicReport'])->middleware('throttle:10,1')->name('academic-report.send');
        Route::get('/academic-report/pdf', [ParentController::class, 'downloadAcademicReport'])->middleware('throttle:20,1')->name('academic-report.pdf');
    });

foreach (['hod', 'faculty-officer', 'department-officer'] as $officerRole) {
    Route::middleware(['auth', 'role:' . $officerRole])
        ->prefix($officerRole)
        ->name(str_replace('-', '.', $officerRole) . '.')
        ->group(function () {
            Route::get('/dashboard', [OfficerDashboardController::class, 'index'])->name('dashboard');
            Route::get('/students', [OfficerDashboardController::class, 'students'])->name('students');
            Route::get('/lecturers', [OfficerDashboardController::class, 'lecturers'])->name('lecturers');
            Route::get('/courses', [OfficerDashboardController::class, 'courses'])->name('courses');
            Route::get('/students/{student}', [\App\Http\Controllers\Academic\OfficerWorkflowController::class, 'student'])->name('students.show');
        });
}

// Officer workflows (scope enforced in OfficerWorkflowController via OfficerScope)
Route::middleware(['auth', 'role:hod'])->prefix('hod')->name('hod.')->controller(\App\Http\Controllers\Academic\OfficerWorkflowController::class)->group(function () {
    Route::get('/registrations', 'registrations')->name('registrations');
    Route::post('/registrations/{enrollment}/approve', 'approveRegistration')->name('registrations.approve');
    Route::post('/registrations/{enrollment}/reject', 'rejectRegistration')->name('registrations.reject');
    Route::get('/results', 'results')->name('results');
    Route::post('/results/{course}', 'decideResults')->name('results.decide');
    Route::put('/courses/{course}/lecturer', 'allocateLecturer')->name('courses.allocate');
    Route::get('/attendance', 'attendance')->name('attendance');
    Route::post('/attendance/{course}/alert', 'alertAttendance')->name('attendance.alert');
});
Route::middleware(['auth', 'role:faculty-officer'])->prefix('faculty-officer')->name('faculty.officer.')->controller(\App\Http\Controllers\Academic\OfficerWorkflowController::class)->group(function () {
    Route::get('/results', 'results')->name('results');
    Route::post('/results/{course}', 'decideResults')->name('results.decide');
    Route::get('/reports', 'report')->name('reports');
    Route::get('/timetable', 'timetable')->name('timetable');
});
Route::middleware(['auth', 'role:department-officer'])->prefix('department-officer')->name('department.officer.')->controller(\App\Http\Controllers\Academic\OfficerWorkflowController::class)->group(function () {
    Route::get('/timetable', 'timetable')->name('timetable');
    Route::post('/timetable', 'storeTimetable')->name('timetable.store');
    Route::delete('/timetable/{timetable}', 'destroyTimetable')->name('timetable.destroy');
    Route::put('/students/{student}', 'updateStudent')->name('students.update');
    Route::post('/courses', 'storeCourse')->name('courses.store');
    Route::post('/courses/{course}/status', 'toggleCourse')->name('courses.status');
    Route::get('/enquiries', 'enquiries')->name('enquiries');
    Route::put('/enquiries/{enquiry}', 'updateEnquiry')->name('enquiries.update');
});

/*
|--------------------------------------------------------------------------
| Community Routes (All authenticated users)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])
    ->prefix('community')
    ->name('community.')
    ->group(function () {
        Route::get('/', [CommunityController::class, 'index'])->name('index');
        Route::get('/create', [CommunityController::class, 'create'])->name('create');
        Route::post('/', [CommunityController::class, 'store'])->middleware('throttle:user-writes')->name('store');
        Route::get('/my-discussions', [CommunityController::class, 'myDiscussions'])->name('my-discussions');
        Route::get('/{discussion}', [CommunityController::class, 'show'])->name('show');
        Route::get('/{discussion}/edit', [CommunityController::class, 'edit'])->name('edit');
        Route::put('/{discussion}', [CommunityController::class, 'update'])->name('update');
        Route::delete('/{discussion}', [CommunityController::class, 'destroy'])->name('destroy');
        Route::post('/{discussion}/comments', [CommunityController::class, 'storeComment'])->middleware('throttle:user-writes')->name('comments.store');
        Route::post('/comments/{comment}/solution', [CommunityController::class, 'markAsSolution'])->name('comments.solution');
        Route::post('/reactions/toggle', [CommunityController::class, 'toggleReaction'])->name('reactions.toggle');
    });

/*
|--------------------------------------------------------------------------
| AI Insights Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])
    ->prefix('ai-insights')
    ->name('ai-insights.')
    ->group(function () {
    Route::get('/', [AiInsightController::class, 'index'])->name('index');
    Route::get('/dashboard', [AiInsightController::class, 'dashboard'])->name('dashboard');
    Route::get('/predictions', [AiInsightController::class, 'predictions'])->name('predictions');
    Route::post('/generate', [AiInsightController::class, 'generateInsights'])->name('generate');
    Route::get('/student/{student}', [AiInsightController::class, 'studentInsights'])->name('student');
    Route::get('/{insight}', [AiInsightController::class, 'show'])->name('show');
    Route::post('/{insight}/actioned', [AiInsightController::class, 'markAsActioned'])->name('actioned');
});

/*
|--------------------------------------------------------------------------
| Shared Dashboard Route
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->get('/events', [EventController::class, 'index'])->name('events.index');

Route::middleware(['auth'])->get('/dashboard', function () {
    $user = auth()->user();

    return redirect()->route($user->dashboardRouteName());
})->name('dashboard');

Route::middleware(['auth', 'role:community-user'])->get('/community-dashboard', function () {
    $discussions = \App\Models\Discussion::active()->visibleTo(auth()->user())->with('user')->latest()->limit(6)->get();
    $mine = \App\Models\Discussion::where('user_id', auth()->id())->count();

    return view('dashboard.community', compact('discussions', 'mine'));
})->name('community.dashboard');

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])
    ->prefix('api')
    ->group(function () {
        Route::get('/notifications/unread-count', function () {
            return response()->json([
                'count' => auth()->user()->getUnreadNotificationsCount(),
            ]);
        })->name('api.notifications.count');
        
        Route::post('/notifications/mark-read', function () {
            auth()->user()->notifications()->unread()->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
            return response()->json(['success' => true]);
        })->name('api.notifications.mark-read');
    });

/*
|--------------------------------------------------------------------------
| Ona Campus complete platform: academics, finance, admissions, portals
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Academic\AcademicStructureController;
use App\Http\Controllers\Academic\GradingController;
use App\Http\Controllers\Academic\CourseAdminController;
use App\Http\Controllers\Academic\RegistrationApprovalController;
use App\Http\Controllers\Academic\ResultReviewController;
use App\Http\Controllers\Academic\AttendanceAdminController;
use App\Http\Controllers\Academic\StudentRecordsController;
use App\Http\Controllers\Academic\AuditLogController;
use App\Http\Controllers\Academic\LecturerGradebookController;
use App\Http\Controllers\Academic\LecturerRegisterController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Admissions\AdmissionsAdminController;
use App\Http\Controllers\Admissions\PublicAdmissionsController;
use App\Http\Controllers\Portal\StudentAcademicsController;
use App\Http\Controllers\Portal\ParentPortalController;
use App\Http\Controllers\Portal\NotificationCenterController;
use App\Http\Controllers\Portal\CalendarController;
use App\Http\Controllers\Portal\AlumniController;

// Public: programmes, admissions, application tracking, alumni directory
Route::get('/institutions/{slug}/programmes', [PublicAdmissionsController::class, 'programmes'])->name('institutions.programmes');
Route::get('/institutions/{slug}/apply', [PublicAdmissionsController::class, 'create'])->name('institutions.apply');
Route::post('/institutions/{slug}/apply', [PublicAdmissionsController::class, 'store'])->middleware('throttle:public-forms')->name('institutions.apply.store');
Route::get('/institutions/{slug}/alumni', [AlumniController::class, 'directory'])->name('institutions.alumni');
Route::get('/admissions/track', [PublicAdmissionsController::class, 'trackForm'])->name('admissions.track');
Route::post('/admissions/track', [PublicAdmissionsController::class, 'track'])->middleware('throttle:10,1')->name('admissions.track.lookup');
Route::get('/admissions/letter/{application}', [PublicAdmissionsController::class, 'letter'])->middleware('signed')->name('admissions.letter');

// Institution administrator: academic structure, grading, courses, results, attendance, records, audit
Route::middleware(['auth', 'role:university-admin'])->prefix('admin')->name('universityadmin.')->group(function () {
    Route::get('/academics', [AcademicStructureController::class, 'index'])->name('academics');
    Route::post('/academics/sessions', [AcademicStructureController::class, 'storeSession'])->name('academics.sessions.store');
    Route::put('/academics/terms/{term}', [AcademicStructureController::class, 'updateTerm'])->name('academics.terms.update');
    Route::post('/academics/terms/{term}/current', [AcademicStructureController::class, 'makeCurrent'])->name('academics.terms.current');
    Route::post('/academics/terms/{term}/registration', [AcademicStructureController::class, 'toggleRegistration'])->name('academics.terms.registration');
    Route::post('/academics/faculties', [AcademicStructureController::class, 'storeFaculty'])->name('academics.faculties.store');
    Route::put('/academics/departments/{department}/faculty', [AcademicStructureController::class, 'assignFaculty'])->name('academics.departments.faculty');
    Route::post('/academics/programmes', [AcademicStructureController::class, 'storeProgramme'])->name('academics.programmes.store');
    Route::put('/academics/programmes/{programme}', [AcademicStructureController::class, 'updateProgramme'])->name('academics.programmes.update');
    Route::post('/academics/calendar', [AcademicStructureController::class, 'storeCalendarEntry'])->name('academics.calendar.store');
    Route::delete('/academics/calendar/{entry}', [AcademicStructureController::class, 'destroyCalendarEntry'])->name('academics.calendar.destroy');
    Route::post('/academics/venues', [AcademicStructureController::class, 'storeVenue'])->name('academics.venues.store');
    Route::get('/academics/settings', [AcademicStructureController::class, 'settings'])->name('academics.settings');
    Route::put('/academics/settings', [AcademicStructureController::class, 'updateSettings'])->name('academics.settings.update');

    Route::get('/grading', [GradingController::class, 'index'])->name('grading');
    Route::post('/grading', [GradingController::class, 'storePreset'])->name('grading.store');
    Route::put('/grading/{scale}', [GradingController::class, 'update'])->name('grading.update');
    Route::post('/grading/{scale}/default', [GradingController::class, 'makeDefault'])->name('grading.default');

    Route::get('/courses/{course}', [CourseAdminController::class, 'show'])->name('courses.show');
    Route::put('/courses/{course}/requirements', [CourseAdminController::class, 'updatePrerequisites'])->name('courses.requirements');
    Route::post('/courses/{course}/archive', [CourseAdminController::class, 'archive'])->name('courses.archive');
    Route::post('/courses/{course}/restore', [CourseAdminController::class, 'restore'])->name('courses.restore');

    Route::get('/results-review', [ResultReviewController::class, 'index'])->name('results.review');
    Route::get('/results-review/{course}', [ResultReviewController::class, 'show'])->name('results.batch');
    Route::post('/results-review/{course}', [ResultReviewController::class, 'decide'])->name('results.decide');
    Route::post('/results/{result}/correction', [ResultReviewController::class, 'requestCorrection'])->name('results.correction');
    Route::post('/result-corrections/{correction}', [ResultReviewController::class, 'decideCorrection'])->name('results.corrections.decide');

    Route::get('/attendance-report', [AttendanceAdminController::class, 'report'])->name('attendance.report');
    Route::get('/attendance-sessions/{session}', [AttendanceAdminController::class, 'session'])->name('attendance.session');
    Route::post('/attendance-records/{attendance}/correct', [AttendanceAdminController::class, 'correct'])->name('attendance.correct');

    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log');
});

// Registry (registrar or institution administrator): admissions, registration approval, student records
Route::middleware(['auth', 'role:university-admin,registrar'])->prefix('registry')->name('registry.')->group(function () {
    Route::get('/', [AdmissionsAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/admissions', [AdmissionsAdminController::class, 'index'])->name('admissions');
    Route::get('/admissions/{application}', [AdmissionsAdminController::class, 'show'])->name('admissions.show');
    Route::post('/admissions/{application}/status', [AdmissionsAdminController::class, 'transition'])->name('admissions.status');
    Route::post('/admissions/{application}/enrol', [AdmissionsAdminController::class, 'enrol'])->name('admissions.enrol');
    Route::get('/admissions/{application}/documents/{document}', [AdmissionsAdminController::class, 'document'])->name('admissions.document');
    Route::get('/registrations', [RegistrationApprovalController::class, 'index'])->name('registrations');
    Route::post('/registrations/{enrollment}/approve', [RegistrationApprovalController::class, 'approve'])->name('registrations.approve');
    Route::post('/registrations/{enrollment}/reject', [RegistrationApprovalController::class, 'reject'])->name('registrations.reject');
    Route::get('/students/{student}', [StudentRecordsController::class, 'show'])->name('students.show');
    Route::put('/students/{student}/assignment', [StudentRecordsController::class, 'assign'])->name('students.assign');
    Route::post('/students/{student}/status', [StudentRecordsController::class, 'changeStatus'])->name('students.status');
    Route::post('/students-promotion', [StudentRecordsController::class, 'bulkPromote'])->name('students.promote');
});

// Finance (bursar or institution administrator)
Route::middleware(['auth', 'role:university-admin,bursar'])->prefix('finance')->name('finance.')->group(function () {
    Route::get('/', [FinanceController::class, 'index'])->name('index');
    Route::get('/setup', [FinanceController::class, 'setup'])->name('setup');
    Route::post('/categories', [FinanceController::class, 'storeCategory'])->name('categories.store');
    Route::post('/structures', [FinanceController::class, 'storeStructure'])->name('structures.store');
    Route::delete('/structures/{structure}', [FinanceController::class, 'destroyStructure'])->name('structures.destroy');
    Route::post('/invoices/generate', [FinanceController::class, 'generate'])->name('invoices.generate');
    Route::get('/invoices/{invoice}', [FinanceController::class, 'showInvoice'])->name('invoices.show');
    Route::post('/invoices/{invoice}/adjust', [FinanceController::class, 'adjust'])->name('invoices.adjust');
    Route::post('/invoices/{invoice}/cancel', [FinanceController::class, 'cancel'])->name('invoices.cancel');
    Route::post('/invoices/{invoice}/payments', [FinanceController::class, 'recordPayment'])->name('invoices.payments');
    Route::post('/payments/{payment}/verify', [FinanceController::class, 'verify'])->name('payments.verify');
    Route::get('/payments/{payment}/evidence', [FinanceController::class, 'evidence'])->name('payments.evidence');
    Route::get('/report', [FinanceController::class, 'report'])->name('report');
});

// Lecturer: gradebook (CA + exam), attendance registers
Route::middleware(['auth', 'role:lecturer'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/gradebook/{course}', [LecturerGradebookController::class, 'show'])->name('gradebook');
    Route::post('/gradebook/{course}', [LecturerGradebookController::class, 'save'])->name('gradebook.save');
    Route::post('/gradebook/{course}/submit', [LecturerGradebookController::class, 'submit'])->name('gradebook.submit');
    Route::post('/results/{result}/correction', [LecturerGradebookController::class, 'requestCorrection'])->name('results.correction');
    Route::get('/registers', [LecturerRegisterController::class, 'index'])->name('registers');
    Route::post('/registers/courses/{course}', [LecturerRegisterController::class, 'open'])->name('registers.open');
    Route::get('/registers/{session}', [LecturerRegisterController::class, 'show'])->name('registers.show');
    Route::post('/registers/{session}', [LecturerRegisterController::class, 'mark'])->name('registers.mark');
    Route::post('/attendance-records/{attendance}/correct', [LecturerRegisterController::class, 'correct'])->name('attendance.correct');
});

// Student portal additions
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/transcript', [StudentAcademicsController::class, 'transcript'])->name('transcript');
    Route::get('/transcript.pdf', [StudentAcademicsController::class, 'transcriptPdf'])->middleware('throttle:10,1')->name('transcript.pdf');
    Route::post('/transcript/email', [StudentAcademicsController::class, 'emailTranscript'])->middleware('throttle:10,1')->name('transcript.email');
    Route::get('/attendance-summary', [StudentAcademicsController::class, 'attendanceSummary'])->name('attendance.summary');
    Route::get('/fees', [StudentAcademicsController::class, 'fees'])->name('fees');
    Route::post('/fees/{invoice}/payments', [StudentAcademicsController::class, 'submitPayment'])->middleware('throttle:user-writes')->name('fees.pay');
    Route::get('/fees/receipts/{payment}', [StudentAcademicsController::class, 'receipt'])->name('fees.receipt');
});

// Parent portal additions
Route::middleware(['auth', 'role:parent'])->prefix('parent')->name('parent.')->group(function () {
    Route::get('/fees', [ParentPortalController::class, 'fees'])->name('fees');
    Route::post('/fees/{invoice}/payments', [ParentPortalController::class, 'submitPayment'])->middleware('throttle:user-writes')->name('fees.pay');
    Route::get('/fees/receipts/{payment}', [ParentPortalController::class, 'receipt'])->name('fees.receipt');
    Route::get('/children/{student}/timetable', [ParentPortalController::class, 'timetable'])->name('children.timetable');
});

// Everyone signed in: notification centre, preferences, institution calendar, alumni profile
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationCenterController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}/go', [NotificationCenterController::class, 'open'])->name('notifications.go');
    Route::post('/notifications/read-all', [NotificationCenterController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notification-preferences', [NotificationCenterController::class, 'preferences'])->name('notifications.preferences');
    Route::put('/notification-preferences', [NotificationCenterController::class, 'updatePreferences'])->name('notifications.preferences.update');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::get('/alumni/profile', [AlumniController::class, 'edit'])->name('alumni.profile');
    Route::put('/alumni/profile', [AlumniController::class, 'update'])->name('alumni.profile.update');
    Route::delete('/alumni/profile', [AlumniController::class, 'destroy'])->name('alumni.profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Campus services: library, accommodation, coursework, documents, support,
| scholarships and public website content
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Campus\ContentController;
use App\Http\Controllers\Campus\DocumentController;
use App\Http\Controllers\Campus\HostelController;
use App\Http\Controllers\Campus\LibraryController;
use App\Http\Controllers\Campus\SupportController;
use App\Http\Controllers\Finance\ScholarshipController;
use App\Http\Controllers\Teaching\CourseworkController;

Route::middleware(['auth', 'role:university-admin'])->prefix('admin')->group(function () {
    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
    Route::put('/library/books/{book}', [LibraryController::class, 'updateBook'])->name('library.books.update');
    Route::post('/library/loans', [LibraryController::class, 'issue'])->name('library.issue');
    Route::post('/library/loans/{loan}/return', [LibraryController::class, 'return'])->name('library.loans.return');

    Route::get('/accommodation', [HostelController::class, 'index'])->name('accommodation.index');
    Route::post('/accommodation/hostels', [HostelController::class, 'storeHostel'])->name('accommodation.hostels.store');
    Route::post('/accommodation/hostels/{hostel}/rooms', [HostelController::class, 'storeRoom'])->name('accommodation.rooms.store');
    Route::post('/accommodation/allocations', [HostelController::class, 'allocate'])->name('accommodation.allocate');
    Route::post('/accommodation/allocations/{allocation}/vacate', [HostelController::class, 'vacate'])->name('accommodation.vacate');

    Route::get('/website', [ContentController::class, 'index'])->name('content.index');
    Route::post('/website/posts', [ContentController::class, 'store'])->name('content.posts.store');
    Route::get('/website/posts/{post}/edit', [ContentController::class, 'edit'])->name('content.posts.edit');
    Route::put('/website/posts/{post}', [ContentController::class, 'update'])->name('content.posts.update');
    Route::delete('/website/posts/{post}', [ContentController::class, 'destroy'])->name('content.posts.destroy');
    Route::post('/website/gallery', [ContentController::class, 'storeImage'])->name('content.gallery.store');
    Route::delete('/website/gallery/{image}', [ContentController::class, 'destroyImage'])->name('content.gallery.destroy');
});

Route::middleware(['auth', 'role:university-admin,bursar'])->prefix('finance')->name('finance.')->group(function () {
    Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships');
    Route::post('/scholarships', [ScholarshipController::class, 'store'])->name('scholarships.store');
    Route::post('/scholarships/{scholarship}/toggle', [ScholarshipController::class, 'toggle'])->name('scholarships.toggle');
    Route::post('/scholarships/award', [ScholarshipController::class, 'award'])->name('scholarships.award');
});

Route::middleware(['auth', 'role:lecturer'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/coursework/{course}', [CourseworkController::class, 'lecturerCourse'])->name('coursework');
    Route::post('/coursework/{course}/materials', [CourseworkController::class, 'storeMaterial'])->name('coursework.materials.store');
    Route::delete('/coursework/materials/{material}', [CourseworkController::class, 'destroyMaterial'])->name('coursework.materials.destroy');
    Route::post('/coursework/{course}/assignments', [CourseworkController::class, 'storeAssignment'])->name('coursework.assignments.store');
    Route::get('/coursework/assignments/{assignment}', [CourseworkController::class, 'submissions'])->name('coursework.submissions');
    Route::post('/coursework/submissions/{submission}/grade', [CourseworkController::class, 'grade'])->name('coursework.grade');
});

Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/coursework', [CourseworkController::class, 'studentIndex'])->name('coursework.index');
    Route::get('/coursework/{course}', [CourseworkController::class, 'studentCourse'])->name('coursework');
    Route::post('/coursework/assignments/{assignment}/submit', [CourseworkController::class, 'submit'])->middleware('throttle:user-writes')->name('coursework.submit');
});

Route::middleware(['auth', 'role:student'])->get('/accommodation/mine', [HostelController::class, 'mine'])->name('accommodation.mine');

Route::middleware(['auth', 'role:student,lecturer'])->group(function () {
    Route::get('/coursework/materials/{material}/download', [CourseworkController::class, 'downloadMaterial'])->name('coursework.materials.download');
    Route::get('/coursework/submissions/{submission}/download', [CourseworkController::class, 'downloadSubmission'])->name('coursework.submissions.download');
});

Route::middleware(['auth', 'institution.member'])->group(function () {
    Route::get('/library/my-loans', [LibraryController::class, 'mine'])->name('library.mine');
    Route::get('/library/catalogue', [LibraryController::class, 'catalogue'])->name('library.catalogue');

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::post('/support', [SupportController::class, 'store'])->middleware('throttle:user-writes')->name('support.store');
    Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->middleware('throttle:user-writes')->name('support.reply');
    Route::post('/support/{ticket}/close', [SupportController::class, 'close'])->name('support.close');
});
