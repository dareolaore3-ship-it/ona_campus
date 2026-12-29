<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

/**
 * Needs the dedicated MySQL database `university_system_targeted_test`.
 * Run with: composer test:targeted (see TESTING.md).
 */
#[\PHPUnit\Framework\Attributes\Group('targeted-db')]
class AccountRecoveryCommandTest extends AccountRecoveryTestCase
{

    public function test_target_must_match_server_approval(): void
    {
        config()->set('account-recovery.approved_database', 'another_database');

        $this->assertSame(1, Artisan::call('accounts:recover', [
            '--check' => true,
            '--email' => 'missing@example.test',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
        ]));
    }

    public function test_disabled_approval_fails_closed(): void
    {
        config()->set('account-recovery.enabled', false);

        $this->assertSame(1, Artisan::call('accounts:recover', [
            '--check' => true,
            '--email' => 'missing@example.test',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
        ]));
    }

    public function test_confirmation_mismatch_is_rejected(): void
    {
        $this->assertSame(1, Artisan::call('accounts:recover', [
            '--role' => Role::SUPER_ADMIN,
            '--email' => 'super-admin@example.test',
            '--name' => 'Super Admin',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
            '--confirm' => 'WRONG',
        ]));
    }

    public function test_password_policy_rejection_creates_nothing(): void
    {
        Role::firstOrCreate(['slug' => Role::SUPER_ADMIN], ['name' => 'Super Admin', 'is_active' => true]);

        $this->artisan('accounts:recover', [
            '--role' => Role::SUPER_ADMIN,
            '--email' => 'weak-super-admin@example.test',
            '--name' => 'Weak Super Admin',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
            '--confirm' => 'RECOVER ACCOUNT super-admin IN university_system_targeted_test (testing)',
        ])->expectsQuestion('Password', 'weak')
            ->expectsQuestion('Confirm password', 'weak')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'weak-super-admin@example.test']);
    }

    public function test_super_admin_is_created_without_university(): void
    {
        Role::firstOrCreate(['slug' => Role::SUPER_ADMIN], ['name' => 'Super Admin', 'is_active' => true]);

        $this->artisan('accounts:recover', [
            '--role' => Role::SUPER_ADMIN,
            '--email' => 'new-super-admin@example.test',
            '--name' => 'New Super Admin',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
            '--confirm' => 'RECOVER ACCOUNT super-admin IN university_system_targeted_test (testing)',
        ])->expectsQuestion('Password', 'A-strong-recovery-password-123!')
            ->expectsQuestion('Confirm password', 'A-strong-recovery-password-123!')
            ->assertExitCode(0);

        $this->assertNull(User::where('email', 'new-super-admin@example.test')->firstOrFail()->university_id);
    }

    public function test_audit_failure_rolls_back_account_creation(): void
    {
        Role::firstOrCreate(['slug' => Role::SUPER_ADMIN], ['name' => 'Super Admin', 'is_active' => true]);
        ActivityLog::creating(static function (): void {
            throw new \RuntimeException('forced audit failure');
        });

        try {
            $this->artisan('accounts:recover', [
                '--role' => Role::SUPER_ADMIN,
                '--email' => 'rolled-back@example.test',
                '--name' => 'Rolled Back',
                '--target-database' => 'university_system_targeted_test',
                '--target-environment' => 'testing',
                '--confirm' => 'RECOVER ACCOUNT super-admin IN university_system_targeted_test (testing)',
            ])->expectsQuestion('Password', 'A-strong-recovery-password-123!')
                ->expectsQuestion('Confirm password', 'A-strong-recovery-password-123!')
                ->assertExitCode(1);
        } finally {
            ActivityLog::flushEventListeners();
        }

        $this->assertDatabaseMissing('users', ['email' => 'rolled-back@example.test']);
    }

    public function test_check_mode_is_read_only(): void
    {
        $before = User::count();

        Artisan::call('accounts:recover', [
            '--check' => true,
            '--email' => 'missing@example.test',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
        ]);

        $this->assertSame($before, User::count());
        $this->assertSame(0, ActivityLog::where('action', 'account_recovery_created')->count());
    }

    public function test_unsupported_role_and_super_admin_university_are_rejected(): void
    {
        $this->assertSame(1, Artisan::call('accounts:recover', [
            '--role' => 'student', '--email' => 'student@example.test', '--name' => 'Student',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
        ]));

        $this->assertSame(1, Artisan::call('accounts:recover', [
            '--role' => Role::SUPER_ADMIN, '--email' => 'admin@example.test', '--name' => 'Admin',
            '--university' => '1', '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
        ]));
    }

    public function test_duplicate_and_soft_deleted_emails_are_preserved_and_rejected(): void
    {
        $role = Role::firstOrCreate(['slug' => Role::COMMUNITY_USER], ['name' => 'Community User', 'is_active' => true]);
        $user = User::create([
            'role_id' => $role->id, 'name' => 'Existing', 'email' => 'existing@example.test',
            'password' => Hash::make('existing-password'), 'is_active' => true,
        ]);
        $user->delete();

        $this->assertSame(1, Artisan::call('accounts:recover', [
            '--role' => Role::COMMUNITY_USER, '--email' => 'existing@example.test', '--name' => 'Replacement',
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
            '--confirm' => 'RECOVER ACCOUNT community-user IN university_system_targeted_test (testing)',
        ]));

        $this->assertSame(1, User::withTrashed()->where('email', 'existing@example.test')->count());
        $this->assertSame('Existing', User::withTrashed()->where('email', 'existing@example.test')->first()->name);
    }

    public function test_university_admin_requires_unassigned_university_and_writes_audit_without_secret(): void
    {
        $role = Role::firstOrCreate(['slug' => Role::UNIVERSITY_ADMIN], ['name' => 'University Admin', 'is_active' => true]);
        $university = University::create(['name' => 'Recovery University', 'code' => 'RECOVERY', 'status' => 'active', 'admin_id' => null]);

        $this->artisan('accounts:recover', [
            '--role' => Role::UNIVERSITY_ADMIN, '--email' => 'admin@example.test', '--name' => 'Recovery Admin',
            '--university' => $university->code,
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
            '--confirm' => 'RECOVER ACCOUNT university-admin IN university_system_targeted_test (testing)',
        ])->expectsQuestion('Password', 'A-strong-recovery-password-123!')
            ->expectsQuestion('Confirm password', 'A-strong-recovery-password-123!')
            ->assertExitCode(0)
            ->doesntExpectOutputToContain('A-strong-recovery-password-123!');

        $created = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertSame($created->id, $university->fresh()->admin_id);
        $audit = ActivityLog::where('action', 'account_recovery_created')->latest()->firstOrFail();
        $this->assertSame($created->id, $audit->entity_id);
        $this->assertStringNotContainsString('A-strong-recovery-password-123!', $audit->toJson());
        $this->assertStringNotContainsString('A-strong-recovery-password-123!', Artisan::output());
    }

    public function test_non_null_university_ownership_is_never_replaced(): void
    {
        $role = Role::firstOrCreate(['slug' => Role::UNIVERSITY_ADMIN], ['name' => 'University Admin', 'is_active' => true]);
        $ownerRole = Role::firstOrCreate(['slug' => Role::COMMUNITY_USER], ['name' => 'Community User', 'is_active' => true]);
        $existingOwner = User::create([
            'role_id' => $ownerRole->id,
            'name' => 'Existing Owner',
            'email' => 'existing-owner@example.test',
            'password' => Hash::make('existing-owner-password'),
            'is_active' => true,
        ]);
        $university = University::create(['name' => 'Owned University', 'code' => 'OWNED', 'status' => 'active', 'admin_id' => $existingOwner->id]);

        $this->artisan('accounts:recover', [
            '--role' => Role::UNIVERSITY_ADMIN, '--email' => 'blocked-admin@example.test', '--name' => 'Blocked Admin',
            '--university' => $university->code,
            '--target-database' => 'university_system_targeted_test',
            '--target-environment' => 'testing',
            '--confirm' => 'RECOVER ACCOUNT university-admin IN university_system_targeted_test (testing)',
        ])->expectsQuestion('Password', 'A-strong-recovery-password-123!')
            ->expectsQuestion('Confirm password', 'A-strong-recovery-password-123!')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'blocked-admin@example.test']);
        $this->assertSame($existingOwner->id, $university->fresh()->admin_id);
    }
}
