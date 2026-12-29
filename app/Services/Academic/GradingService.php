<?php

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\GradingScale;
use Illuminate\Validation\ValidationException;

class GradingService
{
    /** @var array<int, ?GradingScale> */
    private array $scales = [];

    public function defaultScale(?int $institutionId): ?GradingScale
    {
        if (! $institutionId) {
            return null;
        }

        if (! array_key_exists($institutionId, $this->scales)) {
            $this->scales[$institutionId] = GradingScale::withoutGlobalScope('institution')
                ->with('bands')
                ->where('university_id', $institutionId)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();
        }

        return $this->scales[$institutionId];
    }

    public function scaleForCourse(?int $courseId): ?GradingScale
    {
        if (! $courseId) {
            return null;
        }

        $institutionId = Course::withoutGlobalScope('institution')->whereKey($courseId)->value('university_id');

        return $this->defaultScale($institutionId ? (int) $institutionId : null);
    }

    public function forget(): void
    {
        $this->scales = [];
    }

    /**
     * Validate a continuous-assessment and examination score pair against the
     * institution's scale and return the total.
     */
    public function total(GradingScale $scale, ?float $ca, ?float $exam, string $field = 'scores'): ?float
    {
        if ($ca === null && $exam === null) {
            return null;
        }
        $messages = [];
        if ($ca !== null && ($ca < 0 || $ca > $scale->ca_max)) {
            $messages[] = "Continuous assessment must be between 0 and {$scale->ca_max}.";
        }
        if ($exam !== null && ($exam < 0 || $exam > $scale->exam_max)) {
            $messages[] = "Examination score must be between 0 and {$scale->exam_max}.";
        }
        if ($messages) {
            throw ValidationException::withMessages([$field => $messages]);
        }

        return round(($ca ?? 0) + ($exam ?? 0), 2);
    }

    /**
     * Validate a set of bands: they must not overlap and must cover 0..100
     * without gaps larger than a hundredth of a mark.
     *
     * @param array<int, array{grade: string, min_score: float, max_score: float, points: float}> $bands
     * @return array<int, string> problems (empty when valid)
     */
    public function bandProblems(array $bands, float $maxPoint): array
    {
        $problems = [];
        usort($bands, fn ($a, $b) => $a['min_score'] <=> $b['min_score']);
        $expected = 0.0;
        $grades = [];
        foreach ($bands as $band) {
            if ($band['min_score'] > $band['max_score']) {
                $problems[] = "Band {$band['grade']}: minimum is above maximum.";
            }
            if ($band['points'] < 0 || $band['points'] > $maxPoint) {
                $problems[] = "Band {$band['grade']}: points must be between 0 and {$maxPoint}.";
            }
            if (abs($band['min_score'] - $expected) > 0.011) {
                $problems[] = $band['min_score'] > $expected
                    ? "Scores from {$expected} to {$band['min_score']} are not covered by any band."
                    : "Band {$band['grade']} overlaps the band below it.";
            }
            if (in_array(strtoupper($band['grade']), $grades, true)) {
                $problems[] = "Grade {$band['grade']} is used twice.";
            }
            $grades[] = strtoupper($band['grade']);
            $expected = round($band['max_score'] + 0.01, 2);
        }
        if ($bands && abs(end($bands)['max_score'] - 100) > 0.001) {
            $problems[] = 'The highest band must end at 100.';
        }

        return array_values(array_unique($problems));
    }
}
