<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

abstract class AccountRecoveryTestCase extends BaseTestCase
{
    private int $accountRecoveryInitialTransactionLevel = 0;
    private int $accountRecoveryStartedTransactionLevels = 0;

    protected function setUp(): void
    {
        $required = [
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => 'university_system_targeted_test',
        ];

        foreach ($required as $key => $expected) {
            $values = [
                getenv($key),
                $_ENV[$key] ?? null,
                $_SERVER[$key] ?? null,
            ];

            foreach ($values as $value) {
                // Absent and empty values mean no explicit target; conflicts fail closed.
                if ($value !== false && $value !== null && $value !== '' && $value !== $expected) {
                    throw new RuntimeException("Account recovery tests have a conflicting {$key}.");
                }
            }
        }

        foreach ($required as $key => $expected) {
            putenv("{$key}={$expected}");
            $_ENV[$key] = $expected;
            $_SERVER[$key] = $expected;
        }

        parent::setUp();

        if (config('database.default') !== 'mysql') {
            throw new RuntimeException('Account recovery tests require the mysql default connection.');
        }

        if (config('database.connections.mysql.database') !== 'university_system_targeted_test') {
            throw new RuntimeException('Account recovery tests require university_system_targeted_test.');
        }

        $connection = DB::connection();
        $runtimeDatabase = $connection->getDatabaseName();
        if ($runtimeDatabase !== 'university_system_targeted_test') {
            throw new RuntimeException('The runtime database is not university_system_targeted_test.');
        }

        try {
            $this->accountRecoveryInitialTransactionLevel = $connection->transactionLevel();
            $connection->beginTransaction();
            $currentLevel = $connection->transactionLevel();
            if ($currentLevel <= $this->accountRecoveryInitialTransactionLevel) {
                throw new RuntimeException('The test transaction could not be established safely.');
            }
            $this->accountRecoveryStartedTransactionLevels = $currentLevel - $this->accountRecoveryInitialTransactionLevel;
        } catch (Throwable $exception) {
            try {
                $currentLevel = $connection->transactionLevel();
                if ($currentLevel > $this->accountRecoveryInitialTransactionLevel) {
                    $connection->rollBack($this->accountRecoveryInitialTransactionLevel);
                }
            } catch (Throwable) {
                // Preserve the original setup failure.
            }
            throw $exception;
        }

        config()->set('account-recovery.enabled', true);
        config()->set('account-recovery.approved_environment', 'testing');
        config()->set('account-recovery.approved_database', 'university_system_targeted_test');
    }

    protected function tearDown(): void
    {
        if ($this->accountRecoveryStartedTransactionLevels > 0) {
            DB::connection()->rollBack($this->accountRecoveryInitialTransactionLevel);
            $this->accountRecoveryStartedTransactionLevels = 0;
        }

        parent::tearDown();
    }
}
