<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\University;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AiInsight;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class SuperAdminController extends Controller
{
    public function index()
    {
        $stats = [
            'total_universities' => University::count(),
            'active_universities' => University::active()->count(),
            'total_users' => User::count(),
            'active_users' => User::active()->count(),
            'total_students' => User::byRole('student')->count(),
            'total_lecturers' => User::byRole('lecturer')->count(),
            'total_parents' => User::byRole('parent')->count(),
            'total_admins' => User::byRole('university-admin')->count(),
        ];

        $recentActivity = ActivityLog::with('user')
            ->recent(15)
            ->get();

        $recentUniversities = University::with(['admin'])
            ->latest()
            ->limit(10)
            ->get();

        $userGrowth = User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $roleDistribution = User::selectRaw('roles.name as role, COUNT(*) as count')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->groupBy('roles.name')
            ->pluck('count', 'role')
            ->toArray();

        $recentAnnouncements = Announcement::with('user')
            ->latest()
            ->limit(5)
            ->get();

        $aiInsights = AiInsight::with(['user', 'student'])
            ->highPriority()
            ->unread()
            ->recent(10)
            ->get();

        $systemHealth = $this->getSystemHealth();
        $newEnquiries = \App\Models\Enquiry::withoutGlobalScopes()->whereNull('university_id')->where('status', 'new')->count();
        $suspendedUniversities = University::where('status', 'suspended')->count();

        auth()->user()?->logActivity('viewed_dashboard', 'Super Admin accessed dashboard');

        return view('dashboard.super-admin', compact(
            'stats',
            'recentActivity',
            'recentUniversities',
            'userGrowth',
            'roleDistribution',
            'recentAnnouncements',
            'aiInsights',
            'systemHealth',
            'newEnquiries',
            'suspendedUniversities'
        ));
    }

    public function universities(Request $request)
    {
        $query = University::with('admin')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $universities = $query->paginate(15)->withQueryString();

        return view('admin.universities.index', compact('universities'));
    }

    public function createUniversity()
    {
        $admins = User::byRole('university-admin')->active()->whereNull('university_id')->orderBy('name')->get();
        $university = new University();
        return view('admin.universities.create', compact('admins', 'university'));
    }

    public function storeUniversity(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:universities',
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'status' => 'required|in:active,inactive,suspended',
            'admin_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('is_active', true)
                ->whereIn('role_id', Role::where('slug', Role::UNIVERSITY_ADMIN)->pluck('id')))],
        ]);

        if (!empty($validated['admin_id']) && User::whereKey($validated['admin_id'])->whereNotNull('university_id')->exists()) {
            abort(422, 'The selected administrator already belongs to a university.');
        }

        $university = University::create($validated);

        $this->logActivity('created', "Created university: {$university->name}", University::class, $university->id);

        return $this->success('University created successfully.', 'superadmin.universities');
    }

    public function editUniversity(University $university)
    {
        // Only administrators who are free or already belong here can be assigned (the update rule enforces this too).
        $admins = User::byRole('university-admin')->active()
            ->where(fn ($q) => $q->whereNull('university_id')->orWhere('university_id', $university->id))
            ->orderBy('name')->get();
        return view('admin.universities.edit', compact('university', 'admins'));
    }

    public function updateUniversity(Request $request, University $university)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:universities,code,' . $university->id,
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'status' => 'required|in:active,inactive,suspended',
            'admin_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('is_active', true)
                ->whereIn('role_id', Role::where('slug', Role::UNIVERSITY_ADMIN)->pluck('id')))],
        ]);

        if (!empty($validated['admin_id']) && User::whereKey($validated['admin_id'])
            ->whereNotNull('university_id')
            ->where('university_id', '!=', $university->id)
            ->exists()) {
            abort(422, 'The selected administrator belongs to another university.');
        }

        $university->update($validated);

        $this->logActivity('updated', "Updated university: {$university->name}", University::class, $university->id);

        return $this->success('University updated successfully.', 'superadmin.universities');
    }

    public function destroyUniversity(University $university)
    {
        $name = $university->name;
        $university->delete();

        $this->logActivity('deleted', "Deleted university: {$name}", University::class, $university->id);

        return $this->success('University deleted successfully.', 'superadmin.universities');
    }

    public function users(Request $request)
    {
        $query = User::with(['role', 'university'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('role', function ($q) use ($request) {
                $q->where('slug', $request->role);
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $users = $query->paginate(20)->withQueryString();
        $roles = \App\Models\Role::active()->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function toggleUserStatus(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activated' : 'deactivated';

        $this->logActivity('updated', "{$status} user: {$user->name}", User::class, $user->id);

        return $this->success("User {$status} successfully.");
    }

    public function activityLogs(Request $request)
    {
        $query = ActivityLog::with('user')->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->paginate(50)->withQueryString();

        return view('admin.activity-logs', compact('logs'));
    }

    public function settings()
    {
        $settings = \App\Models\Setting::allSettings();
        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        // Only known keys may be written (previously any request field was persisted).
        $validated = $request->validate([
            'app_name' => 'nullable|string|max:120',
            'support_email' => 'nullable|email|max:255',
        ]);

        foreach ($validated as $key => $value) {
            \App\Models\Setting::set($key, $value);
        }

        $this->logActivity('updated', 'Updated platform settings: ' . implode(', ', array_keys($validated)));

        return $this->success('Settings updated successfully.');
    }

    public function reports()
    {
        $universityStats = University::withCount(['students', 'lecturers', 'departments', 'courses'])
            ->get();

        // Grouped in PHP so the report works on MySQL, MariaDB, PostgreSQL and SQLite.
        $monthlyRegistrations = User::where('created_at', '>=', now()->subMonths(12))
            ->get(['created_at'])
            ->groupBy(fn ($user) => $user->created_at->format('Y-m'))
            ->map(fn ($group, $month) => (object) ['month' => $month, 'count' => $group->count()])
            ->sortKeys()
            ->values();

        return view('admin.reports', compact('universityStats', 'monthlyRegistrations'));
    }

    private function getSystemHealth(): array
    {
        return [
            'database_status' => $this->checkDatabase(),
            'storage_status' => $this->checkStorage(),
            'memory_usage' => memory_get_usage(true) / 1024 / 1024,
            'peak_memory' => memory_get_peak_usage(true) / 1024 / 1024,
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'server_time' => now()->toDateTimeString(),
        ];
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkStorage(): array
    {
        $storagePath = storage_path();
        $total = disk_total_space($storagePath);
        $free = disk_free_space($storagePath);
        $used = $total - $free;

        return [
            'total_gb' => round($total / 1024 / 1024 / 1024, 2),
            'used_gb' => round($used / 1024 / 1024 / 1024, 2),
            'free_gb' => round($free / 1024 / 1024 / 1024, 2),
            'usage_percent' => round(($used / $total) * 100, 1),
        ];
    }
}
