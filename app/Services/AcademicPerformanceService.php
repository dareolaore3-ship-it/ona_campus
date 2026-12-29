<?php

namespace App\Services;

use App\Models\Result;
use App\Models\Student;
use Illuminate\Support\Collection;

class AcademicPerformanceService
{
    public function analyze(Student $student): array
    {
        $results = Result::where('student_id', $student->id)
            ->where('status', 'published')
            ->with('course')
            ->orderBy('academic_year')
            ->orderBy('semester')
            ->get();
        $groups = $results->groupBy(fn ($result) => $result->academic_year . '|' . $result->semester);
        $semesters = $groups->map(fn (Collection $semesterResults, string $key) => $this->summarizeSemester($semesterResults, $key))->values();
        $currentKey = $this->academicYear() . '|' . $student->semester;
        $current = $semesters->firstWhere('key', $currentKey);
        $previous = $semesters->filter(fn (array $semester) => $semester['key'] !== $currentKey)->last();
        $overall = $this->summarizeResults($results);
        $currentEnrollments = $student->getCurrentEnrollments();

        return [
            'current_gpa' => $current['gpa'] ?? null,
            'previous_gpa' => $previous['gpa'] ?? null,
            'cgpa' => $overall['gpa'],
            'total_credits_attempted' => $overall['credits_attempted'],
            'total_credits_earned' => $overall['credits_earned'],
            'passed_courses' => $overall['passed_courses'],
            'failed_courses' => $overall['failed_courses'],
            'registered_courses' => $currentEnrollments->count(),
            'academic_status' => $this->status($overall['gpa'], $overall['failed_courses']),
            'semester_gpa' => $semesters->map(fn (array $semester) => [
                'semester' => $semester['label'],
                'gpa' => $semester['gpa'],
            ])->all(),
            'grade_distribution' => $results->groupBy('grade')->map->count()->all(),
            'results' => $results,
        ];
    }

    private function summarizeSemester(Collection $results, string $key): array
    {
        [$academicYear, $semester] = explode('|', $key, 2);
        $summary = $this->summarizeResults($results);

        return $summary + [
            'key' => $key,
            'label' => "Sem {$semester} ({$academicYear})",
        ];
    }

    private function summarizeResults(Collection $results): array
    {
        $creditsAttempted = $results->sum(fn ($result) => (int) $result->credit_hours);
        $totalPoints = $results->sum(fn ($result) => (float) $result->grade_points * (int) $result->credit_hours);
        $passed = $results->filter(fn ($result) => $result->isPassing());

        return [
            'gpa' => $creditsAttempted > 0 ? round($totalPoints / $creditsAttempted, 2) : null,
            'credits_attempted' => $creditsAttempted,
            'credits_earned' => $passed->sum(fn ($result) => (int) $result->credit_hours),
            'passed_courses' => $passed->count(),
            'failed_courses' => $results->reject(fn ($result) => $result->isPassing())->count(),
        ];
    }

    private function status(?float $cgpa, int $failedCourses): string
    {
        if ($cgpa === null) return 'No Published Results';
        if ($failedCourses > 0 || $cgpa < 2.0) return 'At Risk';
        if ($cgpa >= 3.5) return 'Excellent';
        if ($cgpa >= 2.5) return 'Good Standing';
        return 'Needs Improvement';
    }

    private function academicYear(): string
    {
        return now()->year . '-' . (now()->year + 1);
    }
}
