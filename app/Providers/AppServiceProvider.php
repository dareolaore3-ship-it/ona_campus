<?php

namespace App\Providers;

use App\Console\Commands\RecoverAccount;
use App\Support\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        $this->commands([RecoverAccount::class]);

        // Officer roles (HOD, faculty officer, department officer): department/faculty scope inside their institution.
        \Illuminate\Support\Facades\Gate::define('officer-department', fn (\App\Models\User $user, ?int $departmentId) => app(\App\Services\Academic\OfficerScope::class)->coversDepartment($user, $departmentId));
        \Illuminate\Support\Facades\Gate::define('officer-course', fn (\App\Models\User $user, \App\Models\Course $course) => (int) $course->university_id === (int) $user->university_id
            && app(\App\Services\Academic\OfficerScope::class)->coversDepartment($user, $course->department_id));

        // Public, unauthenticated forms.
        RateLimiter::for('public-forms', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('registration', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        // Signed-in users posting content.
        RateLimiter::for('user-writes', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
