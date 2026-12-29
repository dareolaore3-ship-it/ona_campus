<?php

namespace App\Http\Controllers\Concerns;

use App\Models\University;

/** Helpers for staff controllers that always act for the signed-in user's institution. */
trait ActsForInstitution
{
    protected function institution(): University
    {
        $institution = auth()->user()?->university;
        abort_unless($institution, 403, 'Your account is not linked to an institution.');

        return $institution;
    }

    protected function institutionId(): int
    {
        return $this->institution()->id;
    }

    /** Guard for models that are not tenant-scoped themselves (results, enrolments, attendance). */
    protected function assertInstitution(?int $universityId): void
    {
        abort_unless($universityId !== null && (int) $universityId === $this->institutionId(), 404);
    }
}
