<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Needs the dedicated MySQL database `university_system_targeted_test`.
 * Run with: composer test:targeted (see TESTING.md).
 */
#[\PHPUnit\Framework\Attributes\Group('targeted-db')]
class DisposableSuperAdminLoginTest extends BaseTestCase
{
    private const TARGET_DATABASE = 'university_system_targeted_test';

    private int $initialTransactionLevel = 0;
    private int $startedTransactionLevels = 0;

    protected function setUp(): void
    {
        $this->setProcessTarget();
        parent::setUp();

        if (
            config('app.env') !== 'testing'
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.driver') !== 'mysql'
            || config('database.connections.mysql.database') !== self::TARGET_DATABASE
            || config('session.driver') !== 'array'
            || config('cache.default') !== 'array'
        ) {
            throw new RuntimeException('Disposable login test configuration is unsafe.');
        }

        $connection = DB::connection();
        $identity = $connection->selectOne('SELECT DATABASE() AS database_name');
        if (($identity->database_name ?? null) !== self::TARGET_DATABASE) {
            throw new RuntimeException('Disposable login test database identity is unsafe.');
        }

        try {
            $this->initialTransactionLevel = $connection->transactionLevel();
            $connection->beginTransaction();
            $currentLevel = $connection->transactionLevel();

            if ($currentLevel <= $this->initialTransactionLevel) {
                throw new RuntimeException('Disposable login test transaction was not established.');
            }

            $this->startedTransactionLevels = $currentLevel - $this->initialTransactionLevel;
        } catch (Throwable $exception) {
            $this->rollbackOwnedTransactions($connection);
            throw $exception;
        }
    }

    protected function tearDown(): void
    {
        if ($this->startedTransactionLevels > 0) {
            $this->rollbackOwnedTransactions(DB::connection());
        }

        parent::tearDown();
    }

    public function test_disposable_super_admin_can_authenticate(): void
    {
        $password = getenv('DISPOSABLE_SUPERADMIN_PASSWORD');
        if (! is_string($password) || $password === '') {
            throw new RuntimeException('DISPOSABLE_SUPERADMIN_PASSWORD must be supplied for this test process.');
        }

        try {
            $user = User::withTrashed()
                ->with('role')
                ->where('email', 'test.superadmin@edusyn.com')
                ->first();

            $this->assertNotNull($user);
            $this->assertTrue((bool) $user->is_active);
            $this->assertSame('super-admin', $user->role?->slug);
            $this->assertTrue((bool) $user->role?->is_active);

            $response = $this->post('/login', [
                'identifier' => 'test.superadmin@edusyn.com',
                'password' => $password,
            ]);

            $response->assertRedirect(route('superadmin.dashboard', absolute: false));
            $this->assertAuthenticatedAs($user);
        } finally {
            $password = null;
            putenv('DISPOSABLE_SUPERADMIN_PASSWORD');
            unset($_ENV['DISPOSABLE_SUPERADMIN_PASSWORD'], $_SERVER['DISPOSABLE_SUPERADMIN_PASSWORD']);
            unset($password);
        }
    }

    private function setProcessTarget(): void
    {
        $required = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => self::TARGET_DATABASE,
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
        ];

        foreach ($required as $key => $expected) {
            $values = [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];
            foreach ($values as $value) {
                if ($value !== false && $value !== null && $value !== '' && $value !== $expected) {
                    throw new RuntimeException("Disposable login test has a conflicting {$key}.");
                }
            }
        }

        foreach ($required as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    private function rollbackOwnedTransactions($connection): void
    {
        try {
            $currentLevel = $connection->transactionLevel();
            if ($currentLevel > $this->initialTransactionLevel) {
                $connection->rollBack($this->initialTransactionLevel);
            }
        } finally {
            $this->startedTransactionLevels = 0;
        }
    }
}
