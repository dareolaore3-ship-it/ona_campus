<?php

namespace Database\Seeders\Concerns;

/**
 * Demonstration seeders create accounts with the well-known password "password".
 * They must never run against a production database.
 */
trait RefusesProduction
{
    protected function refuseInProduction(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(static::class . ' creates demo accounts with a public password and refuses to run when APP_ENV=production.');
        }
    }
}
