<?php

namespace App\Services\Academic;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\University;

/**
 * Resolves an institution's current session and term.
 *
 * Institutions that have not configured sessions yet fall back to the calendar
 * year convention the application used before ("2026-2027", semester from the
 * student or course record), so existing records stay reachable.
 */
class AcademicCalendar
{
    /** @var array<int, ?AcademicTerm> */
    private array $cache = [];

    public function currentTerm(?int $institutionId): ?AcademicTerm
    {
        if (! $institutionId) {
            return null;
        }

        if (! array_key_exists($institutionId, $this->cache)) {
            $this->cache[$institutionId] = AcademicTerm::withoutGlobalScope('institution')
                ->with('session')
                ->where('university_id', $institutionId)
                ->where('is_current', true)
                ->first();
        }

        return $this->cache[$institutionId];
    }

    public function currentAcademicYear(?int $institutionId): string
    {
        return $this->currentTerm($institutionId)?->session?->code
            ?? AcademicSession::withoutGlobalScope('institution')->where('university_id', $institutionId)->where('is_current', true)->value('code')
            ?? self::legacyAcademicYear();
    }

    public function currentSemester(?int $institutionId, ?string $fallback = '1'): string
    {
        return $this->currentTerm($institutionId)?->semesterKey() ?? (string) $fallback;
    }

    public function registrationOpen(?int $institutionId): bool
    {
        $term = $this->currentTerm($institutionId);

        // Without a configured term, registration follows the pre-existing behaviour (always open).
        return $term === null || $term->registration_open;
    }

    public static function legacyAcademicYear(): string
    {
        return now()->year . '-' . (now()->year + 1);
    }

    public function makeCurrent(AcademicTerm $term): void
    {
        AcademicTerm::withoutGlobalScope('institution')->where('university_id', $term->university_id)->update(['is_current' => false]);
        AcademicSession::withoutGlobalScope('institution')->where('university_id', $term->university_id)->update(['is_current' => false]);
        // Query updates: the in-memory models may already say "current" and would not be saved.
        AcademicTerm::withoutGlobalScope('institution')->whereKey($term->id)->update(['is_current' => true]);
        AcademicSession::withoutGlobalScope('institution')->whereKey($term->academic_session_id)->update(['is_current' => true]);
        $term->is_current = true;
        unset($this->cache[$term->university_id]);
    }

    public function forget(): void
    {
        $this->cache = [];
    }

    public function termLabel(?int $institutionId, string $semester): string
    {
        $institution = $institutionId ? University::find($institutionId) : null;

        return ($institution?->isSchool() ? 'Term ' : 'Semester ') . $semester;
    }
}
