<?php

namespace Tests\Feature\Demo;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoCampusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Seeds the full synthetic demo (as `migrate:fresh --seed` does locally) and opens
 * every page without route parameters as each demo role: none may fail with a 5xx.
 */
class DemoCampusSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNTS = [
        'admin@edusync.com', 'university@edusync.com', 'registrar@edusync.com', 'bursar@edusync.com',
        'lecturer@edusync.com', 'student@edusync.com', 'parent@edusync.com', 'parent2@edusync.com',
        'hod@edusync.com', 'faculty-officer@edusync.com', 'department-officer@edusync.com',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoCampusSeeder::class);
    }

    public function test_demo_data_covers_every_portal(): void
    {
        $this->assertGreaterThanOrEqual(25, \App\Models\Student::count());
        $this->assertGreaterThan(0, \App\Models\Timetable::count());
        $this->assertGreaterThan(0, \App\Models\Attendance::count());
        $this->assertGreaterThan(0, \App\Models\Result::where('status', 'published')->count());
        $this->assertGreaterThan(0, \App\Models\Invoice::count());
        $this->assertGreaterThan(0, \App\Models\FeePayment::where('status', 'verified')->count());
        $this->assertGreaterThan(0, \App\Models\FeePayment::where('status', 'pending')->count());

        // Re-running is safe: nothing is duplicated.
        $counts = [\App\Models\Enrollment::count(), \App\Models\Attendance::count(), \App\Models\Invoice::count(), \App\Models\Result::count()];
        $this->seed(DemoCampusSeeder::class);
        $this->assertSame($counts, [\App\Models\Enrollment::count(), \App\Models\Attendance::count(), \App\Models\Invoice::count(), \App\Models\Result::count()]);
    }

    public function test_demo_officer_accounts_are_scoped(): void
    {
        $hod = \App\Models\User::where('email', 'hod@edusync.com')->firstOrFail();
        $officer = \App\Models\User::where('email', 'department-officer@edusync.com')->firstOrFail();
        $faculty = \App\Models\User::where('email', 'faculty-officer@edusync.com')->firstOrFail();
        $this->assertTrue($hod->hasRole(\App\Models\Role::HOD));
        $this->assertNotNull($hod->department_id);
        $this->assertSame($hod->department_id, $officer->department_id);
        $this->assertNotNull($faculty->faculty_id);
        $scope = app(\App\Services\Academic\OfficerScope::class);
        $this->assertSame([(int) $hod->department_id], $scope->departmentIds($hod));
        $this->assertContains((int) $hod->department_id, $scope->departmentIds($faculty));
        $this->actingAs($hod)->get('/hod/dashboard')->assertOk();
        $this->actingAs($faculty)->get('/faculty-officer/dashboard')->assertOk();
        $this->actingAs($officer)->get('/department-officer/dashboard')->assertOk();
    }

    public function test_demo_seeders_refuse_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new DemoCampusSeeder())->run();
    }

    public function test_every_parameterless_page_renders_for_each_demo_role(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true) && ! str_contains($r->uri(), '{'))
            ->map(fn ($r) => '/' . ltrim($r->uri(), '/'))
            ->reject(fn ($u) => preg_match('#^/(_|sanctum|storage|up$|auth/google|login/google|google)#', $u))
            ->unique()->values();

        $failures = [];
        foreach (self::ACCOUNTS as $email) {
            $user = User::where('email', $email)->firstOrFail();
            foreach ($uris as $uri) {
                $status = $this->actingAs($user)->get($uri)->getStatusCode();
                if ($status >= 500) {
                    $failures[] = "{$email} {$uri} -> {$status}";
                }
            }
            auth()->logout();
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }
}
