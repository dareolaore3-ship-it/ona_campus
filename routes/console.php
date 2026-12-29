<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('gmail:oauth-token {--output=}', function () {
    if (! app()->environment(['local', 'testing'])) {
        $this->error('This command is only available in the local or testing environment.');
        return 1;
    }

    $token = Cache::pull('gmail.oauth.refresh_token');
    if (! filled($token)) {
        $this->error('No pending Gmail refresh token is available. Complete Google authorization first.');
        return 1;
    }

    $output = $this->option('output');
    if (! is_string($output) || $output === '') {
        $this->error('Specify a new local output path with --output=...; the token is never printed.');
        return 1;
    }

    $handle = @fopen($output, 'x');
    if ($handle === false) {
        $this->error('The output path must be new and writable.');
        return 1;
    }

    fwrite($handle, $token . PHP_EOL);
    fclose($handle);
    if (PHP_OS_FAMILY !== 'Windows') {
        @chmod($output, 0600);
    }

    $this->comment('The one-time token was written to the specified local path and removed from temporary storage.');
    return 0;
})->purpose('Write the one-time local Gmail OAuth refresh token to a new protected path');

Artisan::command('university:seed-demo', function () {
    $this->error('LOCAL DEVELOPMENT ONLY: this command writes demo records to the configured database.');
    if (! app()->environment('local')) {
        $this->error('Refusing to seed: the application environment is not local.');
        return 1;
    }
    if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'university_system') {
        $this->error('Refusing to seed: the active database is not university_system on MySQL.');
        return 1;
    }
    if ($this->ask('Type SEED DEMO DATA to continue') !== 'SEED DEMO DATA') {
        $this->info('Cancelled; no database changes made.');
        return 1;
    }
    foreach (['roles', 'users', 'universities', 'departments', 'courses', 'students', 'parents', 'parent_child_links', 'enrollments'] as $table) {
        if (! DB::getSchemaBuilder()->hasTable($table)) {
            $this->error("Refusing to seed: required table is missing: {$table}.");
            return 1;
        }
    }
    $nonDemoUsers = DB::table('users')->where(function ($query) {
        $query->whereNull('email')->orWhere('email', 'not like', 'demo.%@edusyn.com');
    })->count();
    if ($nonDemoUsers > 0) {
        $this->warn('Existing non-demo users were found. They will not be modified.');
        if ($this->ask('Type PRESERVE EXISTING USERS to continue') !== 'PRESERVE EXISTING USERS') {
            $this->info('Cancelled; no database changes made.');
            return 1;
        }
    }
    $password = $this->secret('Set the shared demo password (minimum 8 characters)');
    if (! is_string($password) || strlen($password) < 8 || $password !== $this->secret('Confirm the demo password')) {
        $this->error('Passwords did not match or were too short. No database changes made.');
        return 1;
    }
    try {
        $counts = app(DemoDataSeeder::class)->seed($password);
        $this->info('Demo data seeded successfully.');
        foreach ($counts as $key => $count) $this->line("{$key}: {$count}");
        $this->comment('Demo accounts use the @edusyn.com domain and the password entered interactively.');
        return 0;
    } catch (Throwable $e) {
        $this->error('Demo seeding failed; the transaction was rolled back.');
        Log::error('Minimal demo seeding failed', ['exception_class' => $e::class, 'message' => $e->getMessage()]);
        report($e);
        return 1;
    }
})->purpose('Safely add connected local demo data after backup confirmation');

Artisan::command('university:add-demo-admin', function () {
    $this->error('LOCAL DEVELOPMENT ONLY: this command adds one demo university administrator.');
    if (! app()->environment('local')) {
        $this->error('Refusing to seed: the application environment is not local.');
        return 1;
    }
    if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'university_system') {
        $this->error('Refusing to seed: the active database is not university_system on MySQL.');
        return 1;
    }
    foreach (['roles', 'users', 'universities'] as $table) {
        if (! DB::getSchemaBuilder()->hasTable($table)) {
            $this->error("Refusing to seed: required table is missing: {$table}.");
            return 1;
        }
    }
    if ($this->ask('Type ADD DEMO UNIVERSITY ADMIN to continue') !== 'ADD DEMO UNIVERSITY ADMIN') {
        $this->info('Cancelled; no database changes made.');
        return 1;
    }
    $email = 'demo.universityadmin@edusyn.com';
    if (DB::table('users')->where('email', $email)->exists()) {
        $this->info('The demo university-admin account already exists; no changes made.');
        return 0;
    }
    $role = DB::table('roles')->where('slug', 'university-admin')->where('is_active', true)->first();
    if (! $role) {
        $this->error('Refusing to seed: the active university-admin role does not exist.');
        return 1;
    }
    $university = DB::table('universities')->where('code', 'DEMO-INST')->whereNull('deleted_at')->first();
    if (! $university) {
        $this->error('Refusing to seed: the demo institution (DEMO-INST) was not found.');
        return 1;
    }
    $password = $this->secret('Set the demo university-admin password (minimum 8 characters)');
    if (! is_string($password) || strlen($password) < 8 || $password !== $this->secret('Confirm the demo password')) {
        $this->error('Passwords did not match or were too short. No database changes made.');
        return 1;
    }
    try {
        DB::transaction(function () use ($email, $role, $university, $password): void {
            if (DB::table('users')->where('email', $email)->exists()) return;
            DB::table('users')->insert([
                'role_id' => $role->id,
                'university_id' => $university->id,
                'name' => 'Demo University Administrator',
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
        $this->info('Demo university-admin account created.');
        return 0;
    } catch (Throwable $e) {
        $this->error('Demo admin creation failed; the transaction was rolled back.');
        Log::error('Demo university-admin creation failed', ['exception_class' => $e::class, 'message' => $e->getMessage()]);
        return 1;
    }
})->purpose('Add one idempotent demo university-admin account');
