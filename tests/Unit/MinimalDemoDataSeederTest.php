<?php

namespace Tests\Unit;

use Tests\TestCase;

class MinimalDemoDataSeederTest extends TestCase
{
    public function test_minimal_demo_seeder_declares_only_the_requested_accounts_and_links(): void
    {
        $source = file_get_contents(base_path('database/seeders/DemoDataSeeder.php'));

        $this->assertStringContainsString('demo.student{$n}@edusyn.com', $source);
        $this->assertStringContainsString('demo.parent{$n}@edusyn.com', $source);
        $this->assertStringContainsString("'status'=>'approved'", $source);
        $this->assertStringContainsString("'parent_id'=>\$parents[\$n]", $source);
        $this->assertStringContainsString("'student_id'=>\$students[\$n]", $source);
        $this->assertStringContainsString("updateOrInsert", $source);
    }

    public function test_role_seeder_is_insert_only_and_contains_the_university_admin_role(): void
    {
        $source = file_get_contents(base_path('database/seeders/RoleSeeder.php'));

        $this->assertStringContainsString("'slug' => 'university-admin'", $source);
        $this->assertStringContainsString("'is_active' => true", $source);
        $this->assertStringContainsString('Role::firstOrCreate', $source);
        $this->assertStringNotContainsString('Role::updateOrCreate', $source);
    }
}
