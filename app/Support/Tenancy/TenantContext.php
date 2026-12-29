<?php

namespace App\Support\Tenancy;

/**
 * Holds the institution (tenant) the current request is acting for.
 *
 * Set by the SetInstitutionContext middleware for authenticated users who
 * belong to an institution and are not platform super administrators. While
 * set, every model using BelongsToInstitution is automatically filtered to
 * that institution, so a missing `where university_id = ?` in a controller
 * cannot leak another institution's records.
 *
 * Console commands, queued jobs and super-admin requests run without a
 * tenant and therefore see all institutions; they must scope explicitly.
 */
class TenantContext
{
    private ?int $institutionId = null;

    public function set(?int $institutionId): void
    {
        $this->institutionId = $institutionId;
    }

    public function id(): ?int
    {
        return $this->institutionId;
    }

    public function active(): bool
    {
        return $this->institutionId !== null;
    }

    public function clear(): void
    {
        $this->institutionId = null;
    }

    /** Run a callback with tenant scoping temporarily disabled (e.g. platform-level jobs). */
    public function withoutTenant(callable $callback): mixed
    {
        $previous = $this->institutionId;
        $this->institutionId = null;

        try {
            return $callback();
        } finally {
            $this->institutionId = $previous;
        }
    }
}
