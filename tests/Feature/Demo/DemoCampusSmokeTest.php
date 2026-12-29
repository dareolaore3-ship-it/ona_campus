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
