<?php

namespace App\Services;

use App\Models\ParentModel;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Support\PhoneNumberNormalizer;
use Illuminate\Database\Eloquent\Collection;

final class ParentResultLookupService
{
    public function findParentByPhone(?string $phone): ?ParentModel
    {
        $normalizedPhone = PhoneNumberNormalizer::normalize($phone);

        if ($normalizedPhone === null) {
            return null;
        }

        $parents = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->where('slug', Role::PARENT))
            ->with('parent')
            ->get()
            ->filter(fn (User $user) => PhoneNumberNormalizer::normalize($user->phone) === $normalizedPhone)
            ->pluck('parent')
            ->filter();

        return $parents->count() === 1 ? $parents->first() : null;
    }

    public function approvedStudentsForPhone(?string $phone): Collection
    {
        $parent = $this->findParentByPhone($phone);

        return $parent?->students()->with('user')->get() ?? new Collection();
    }

    public function publishedResultsForStudent(
        ?string $parentPhone,
        string $studentIdentifier,
        ?string $academicYear = null,
        ?string $semester = null,
    ): Collection {
        $parent = $this->findParentByPhone($parentPhone);

        if ($parent === null) {
            return new Collection();
        }

        $student = $parent->students()
            ->where('students.student_id', $studentIdentifier)
            ->first();

        if ($student === null) {
            return new Collection();
        }

        return Result::query()
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->when($academicYear !== null, fn ($query) => $query->where('academic_year', $academicYear))
            ->when($semester !== null, fn ($query) => $query->where('semester', $semester))
            ->with('course')
            ->latest('published_at')
            ->get();
    }
}
