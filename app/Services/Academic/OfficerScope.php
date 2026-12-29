<?php

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;

/**
 * Server-side scope of the officer roles, always inside the officer's own institution:
 *  - head of department (HOD) and department officer: their department (users.department_id);
 *  - faculty officer: every department of their faculty (users.faculty_id).
 * Anything outside the institution is "not found" (404); inside it but outside the
 * officer's department/faculty is "forbidden" (403).
 */
class OfficerScope
{
    /** @return array<int, int> */
    public function departmentIds(User $user): array
    {
        if (! $user->university_id) {
            return [];
        }

        return match ($user->role?->slug) {
            Role::HOD, Role::DEPARTMENT_OFFICER => $user->department_id
                ? Department::withoutGlobalScope('institution')->where('university_id', $user->university_id)->whereKey($user->department_id)->pluck('id')->map(fn ($id) => (int) $id)->all()
                : [],
            Role::FACULTY_OFFICER => $user->faculty_id
                ? Department::withoutGlobalScope('institution')->where('university_id', $user->university_id)->where('faculty_id', $user->faculty_id)->pluck('id')->map(fn ($id) => (int) $id)->all()
                : [],
            default => [],
        };
    }

    public function coversDepartment(User $user, ?int $departmentId): bool
    {
        return $departmentId !== null && in_array((int) $departmentId, $this->departmentIds($user), true);
    }

    /** 404 for another institution's course, 403 for a course outside the officer's scope. */
    public function authorizeCourse(User $user, ?Course $course): Course
    {
        abort_unless($course && (int) $course->university_id === (int) $user->university_id, 404);
        abort_unless(\Illuminate\Support\Facades\Gate::forUser($user)->allows('officer-course', $course), 403, 'This course is outside your department or faculty.');

        return $course;
    }

    public function authorizeInstitution(User $user, ?int $universityId): void
    {
        abort_unless($universityId !== null && (int) $universityId === (int) $user->university_id, 404);
    }

    public function scopeLabel(User $user): string
    {
        if ($user->hasRole(Role::FACULTY_OFFICER)) {
            return $user->faculty_id ? (\App\Models\Faculty::withoutGlobalScope('institution')->whereKey($user->faculty_id)->value('name') ?? 'Faculty') : 'No faculty assigned';
        }

        return $user->department_id ? (Department::withoutGlobalScope('institution')->whereKey($user->department_id)->value('name') ?? 'Department') : 'No department assigned';
    }
}
