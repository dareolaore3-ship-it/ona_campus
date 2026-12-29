<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Throwable;

class RecoverAccount extends Command
{
    protected $signature = 'accounts:recover
        {--check : Perform a read-only account lookup}
        {--role= : Exact role slug for a new account}
        {--email= : Email address for the account}
        {--name= : Display name for the new account}
        {--university= : Active university ID or code when required}
        {--target-database= : Exact database name approved for this operation}
        {--target-environment= : Exact application environment approved for this operation}
        {--confirm= : Exact confirmation phrase for the approved target}';

    protected $description = 'Safely inspect or provision one individual application account';

    private const ALLOWED_ROLES = [
        Role::SUPER_ADMIN,
        Role::UNIVERSITY_ADMIN,
        Role::LECTURER,
        Role::HOD,
        Role::FACULTY_OFFICER,
        Role::DEPARTMENT_OFFICER,
        Role::COMMUNITY_USER,
    ];

    public function handle(): int
    {
        $email = trim((string) $this->option('email'));
        $targetDatabase = trim((string) $this->option('target-database'));
        $targetEnvironment = trim((string) $this->option('target-environment'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $this->error('A valid email address is required.');
            return self::FAILURE;
        }

        if (! $this->guardTarget($targetDatabase, $targetEnvironment)) {
            return self::FAILURE;
        }

        $matches = User::withTrashed()->where('email', $email)->get();

        if ($this->option('check')) {
            if ($matches->isEmpty()) {
                $this->info('No account matched the supplied email.');
                return self::SUCCESS;
            }

            $this->line('An account match exists; no changes were made.');
            foreach ($matches as $match) {
                $this->line(sprintf(
                    'status=%s role_id=%s university_id=%s',
                    $match->trashed() ? 'soft-deleted' : ($match->is_active ? 'active' : 'inactive'),
                    (string) $match->role_id,
                    $match->university_id === null ? 'none' : (string) $match->university_id,
                ));
            }
            return self::SUCCESS;
        }

        $roleSlug = trim((string) $this->option('role'));
        $name = trim((string) $this->option('name'));

        if (! in_array($roleSlug, self::ALLOWED_ROLES, true)) {
            $this->error('The requested role is not supported by this command.');
            return self::FAILURE;
        }

        if ($name === '' || strlen($name) > 255) {
            $this->error('A name between 1 and 255 characters is required.');
            return self::FAILURE;
        }

        $role = Role::query()->where('slug', $roleSlug)->where('is_active', true)->first();
        if (! $role) {
            $this->error('The requested role does not exist as an active role.');
            return self::FAILURE;
        }

        $university = $this->resolveUniversity($roleSlug);
        if ($university === false) {
            return self::FAILURE;
        }

        try {
            $this->confirmTarget($targetDatabase, $targetEnvironment, $roleSlug);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        } catch (Throwable) {
            $this->error('Account recovery failed; no changes were committed.');
            return self::FAILURE;
        }

        $password = $this->secret('Password');
        $confirmation = $this->secret('Confirm password');
        if (! is_string($password) || ! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->error('Passwords did not match.');
            return self::FAILURE;
        }

        $passwordValidation = Validator::make(
            ['password' => $password],
            ['password' => ['required', Password::defaults()]],
        );
        if ($passwordValidation->fails()) {
            $this->error('The password does not satisfy the application password policy.');
            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($email, $name, $role, $university, $password): void {
                if (User::withTrashed()->where('email', $email)->exists()) {
                    throw new RuntimeException('An account already exists for this email.');
                }

                if ($university && $role->slug === Role::UNIVERSITY_ADMIN && $university->admin_id !== null) {
                    throw new RuntimeException('The selected university already has an administrator mapping.');
                }

                $user = User::create([
                    'role_id' => $role->id,
                    'university_id' => $university?->id,
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'is_active' => true,
                ]);

                if ($university && $role->slug === Role::UNIVERSITY_ADMIN) {
                    $updated = University::whereKey($university->id)
                        ->whereNull('admin_id')
                        ->update(['admin_id' => $user->id, 'updated_at' => now()]);
                    if ($updated !== 1) {
                        throw new RuntimeException('University administrator ownership changed during recovery.');
                    }
                }

                ActivityLog::create([
                    'user_id' => null,
                    'action' => 'account_recovery_created',
                    'entity_type' => User::class,
                    'entity_id' => $user->id,
                    'description' => 'Account created through the audited recovery command.',
                    'new_values' => [
                        'role' => $role->slug,
                        'university_id' => $university?->id,
                    ],
                    'severity' => 'warning',
                ]);
            });
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->info('Account created. No password or secret was displayed.');
        return self::SUCCESS;
    }

    private function guardTarget(string $targetDatabase, string $targetEnvironment): bool
    {
        $approved = [
            'enabled' => config('account-recovery.enabled'),
            'environment' => config('account-recovery.approved_environment'),
            'database' => config('account-recovery.approved_database'),
        ];

        if ($approved['enabled'] !== true) {
            $this->error('Account recovery is disabled by server configuration.');
            return false;
        }

        if (! is_string($approved['environment']) || ! preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $approved['environment'])) {
            $this->error('The approved target environment is missing or malformed.');
            return false;
        }

        if (! is_string($approved['database']) || ! preg_match('/^[A-Za-z0-9_$-]+$/', $approved['database'])) {
            $this->error('The approved target database is missing or malformed.');
            return false;
        }

        if ($targetEnvironment !== $approved['environment'] || $targetDatabase !== $approved['database']) {
            $this->error('The requested target does not match the server-approved target.');
            return false;
        }

        if (app()->environment() !== $approved['environment']) {
            $this->error('The application environment does not match the approved target.');
            return false;
        }

        if (config('database.default') !== 'mysql') {
            $this->error('Refusing to run unless the default connection is MySQL.');
            return false;
        }

        if ((string) config('database.connections.mysql.database') !== $approved['database']) {
            $this->error('The configured MySQL database does not match the approved target.');
            return false;
        }

        try {
            if ((string) DB::connection()->getDatabaseName() !== $approved['database']) {
                $this->error('The active database connection does not match the approved target.');
                return false;
            }
        } catch (Throwable) {
            $this->error('The active database connection could not be verified.');
            return false;
        }

        return true;
    }

    private function confirmTarget(string $targetDatabase, string $targetEnvironment, string $role): void
    {
        $expected = "RECOVER ACCOUNT {$role} IN {$targetDatabase} ({$targetEnvironment})";
        if ((string) $this->option('confirm') !== $expected) {
            throw new RuntimeException("Type --confirm=\"{$expected}\" to continue.");
        }
    }

    private function resolveUniversity(string $role): University|false|null
    {
        $value = trim((string) $this->option('university'));
        $requiresUniversity = $role !== Role::SUPER_ADMIN;

        if ($role === Role::SUPER_ADMIN && $value !== '') {
            $this->error('Super Admin accounts must not be assigned to a university.');
            return false;
        }

        if ($requiresUniversity && $value === '') {
            $this->error('This role requires an active university.');
            return false;
        }

        if ($value === '') {
            return null;
        }

        $query = University::query()->whereNull('deleted_at')->where('status', 'active');
        $universities = ctype_digit($value)
            ? $query->whereKey((int) $value)->get()
            : $query->where('code', $value)->get();

        if ($universities->count() !== 1) {
            $this->error('The university identifier must resolve to exactly one active university.');
            return false;
        }

        return $universities->first();
    }
}
