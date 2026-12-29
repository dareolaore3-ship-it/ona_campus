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
        Route::get('/timetable', [UniversityAdminController::class, 'timetable'])->name('timetable');
        Route::post('/timetable', [UniversityAdminController::class, 'storeTimetable'])->name('timetable.store');
        Route::put('/timetable/{timetable}', [UniversityAdminController::class, 'updateTimetable'])->name('timetable.update');
        Route::delete('/timetable/{timetable}', [UniversityAdminController::class, 'destroyTimetable'])->name('timetable.destroy');
        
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
        Route::post('/academic-report/send', [ParentController::class, 'sendAcademicReport'])->name('academic-report.send');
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
        });
}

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
    return view('dashboard.community');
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
