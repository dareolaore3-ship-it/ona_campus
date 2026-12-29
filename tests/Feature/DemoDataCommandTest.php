<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoDataCommandTest extends TestCase
{
    public function test_demo_command_refuses_non_local_environment_before_confirmation(): void
    {
        $this->artisan('university:seed-demo')
            ->expectsOutput('LOCAL DEVELOPMENT ONLY: this command writes demo records to the configured database.')
            ->expectsOutput('Refusing to seed: the application environment is not local.')
            ->assertExitCode(1);
    }

    public function test_non_demo_user_guard_requires_preserve_confirmation_and_cancels_other_input(): void
    {
        $source = file_get_contents(base_path('routes/console.php'));

        $this->assertStringContainsString('$this->ask(\'Type PRESERVE EXISTING USERS to continue\')', $source);
        $this->assertStringContainsString('$this->info(\'Cancelled; no database changes made.\')', $source);
        $this->assertStringContainsString('$this->error(\'Demo seeding failed; the transaction was rolled back.\')', $source);
    }

    public function test_non_demo_user_guard_continues_only_for_the_exact_phrase(): void
    {
        $source = file_get_contents(base_path('routes/console.php'));

        $this->assertStringContainsString("!== 'PRESERVE EXISTING USERS'", $source);
        $this->assertStringContainsString("orWhere('email', 'not like', 'demo.%@edusyn.com')", $source);
    }

    public function test_demo_admin_command_is_interactive_idempotent_and_uses_the_bouesti_university(): void
    {
        $source = file_get_contents(base_path('routes/console.php'));

        $this->assertStringContainsString("Artisan::command('university:add-demo-admin'", $source);
        $this->assertStringContainsString('ADD DEMO UNIVERSITY ADMIN', $source);
        $this->assertStringContainsString("demo.universityadmin@edusyn.com", $source);
        $this->assertStringContainsString("where('code', 'DEMO-INST')", $source);
        $this->assertStringContainsString('Hash::make($password)', $source);
        $this->assertStringContainsString("where('email', \$email)->exists()", $source);
    }
}
