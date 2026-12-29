<?php

namespace App\Services\Academic;

use App\Models\Result;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * GPA = sum(grade points x credit units) / sum(credit units) over PUBLISHED results.
 * CGPA applies the same formula to every published result up to a period.
 * Grade points come from the institution's grading scale at the time the
 * result was graded, so institutions on 4.0 and 5.0 scales both work.
 */
class GpaCalculator
{
    public function gpa(Collection $results): ?float
    {
        $units = $results->sum(fn ($r) => (int) $r->credit_hours);
        if ($units <= 0) {
            return null;
        }

        return round($results->sum(fn ($r) => (float) $r->grade_points * (int) $r->credit_hours) / $units, 2);
    }

    public function publishedResults(Student $student): Collection
    {
        return Result::with('course')
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->orderBy('academic_year')
            ->orderBy('semester')
            ->get();
    }

    /**
     * Term-by-term summary with running CGPA.
     *
     * @return array<int, array{academic_year: string, semester: string, results: Collection, units: int, units_passed: int, gpa: ?float, cgpa: ?float}>
     */
    public function termSummaries(Student $student, ?float $passPoint = null): array
    {
        $passPoint ??= app(GradingService::class)->defaultScale($student->university_id)?->pass_point ?? 1.0;
        $all = $this->publishedResults($student);
        $running = collect();
        $out = [];
        foreach ($all->groupBy(fn ($r) => $r->academic_year . '|' . $r->semester) as $key => $results) {
            [$year, $semester] = explode('|', $key);
            $running = $running->concat($results);
            $out[] = [
                'academic_year' => $year,
                'semester' => $semester,
                'results' => $results,
                'units' => (int) $results->sum('credit_hours'),
                'units_passed' => (int) $results->filter(fn ($r) => (float) $r->grade_points >= $passPoint)->sum('credit_hours'),
                'gpa' => $this->gpa($results),
                'cgpa' => $this->gpa($running),
            ];
        }

        return $out;
    }

    public function cgpa(Student $student): ?float
    {
        return $this->gpa($this->publishedResults($student));
    }

    public function classification(?float $cgpa, float $maxPoint): string
    {
        if ($cgpa === null) {
            return 'Not yet classified';
        }
        $ratio = $maxPoint > 0 ? $cgpa / $maxPoint : 0;

        return match (true) {
            $ratio >= 0.9 => 'First class',
            $ratio >= 0.7 => 'Second class (upper)',
            $ratio >= 0.5 => 'Second class (lower)',
            $ratio >= 0.3 => 'Third class',
            $ratio >= 0.2 => 'Pass',
            default => 'Below pass',
        };
    }
}
