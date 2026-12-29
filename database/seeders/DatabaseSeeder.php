<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the synthetic demonstration institution. Every seeder called here refuses
     * to run when APP_ENV=production because the demo accounts share a public password.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            PlatformDemoSeeder::class,
        ]);

        // Day-to-day activity (timetable, registers, results, invoices, notices). Skipped in the
        // automated test environment, where each test builds exactly the records it asserts on.
        if (! app()->environment('testing')) {
            $this->call(DemoCampusSeeder::class);
        }
    }
}
