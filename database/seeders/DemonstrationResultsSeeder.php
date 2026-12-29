<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Result;
use App\Models\Student;
use Illuminate\Database\Seeder;

class DemonstrationResultsSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        $primary = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $students = Student::where('university_id', $primary->university_id)
            ->whereKeyNot($primary->id)
            ->orderBy('id')
            ->take(2)
            ->get()
            ->prepend($primary)
            ->values();

        if ($students->count() < 3) {
            throw new \RuntimeException('At least three students are required for demonstration results.');
        }

        $lecturer = Lecturer::where('university_id', $primary->university_id)->orderBy('id')->firstOrFail();
        $currentYear = now()->year . '-' . (now()->year + 1);
        $previousYear = (now()->year - 1) . '-' . now()->year;
        $courseDefinitions = [
            ['code' => 'DEMO-RES-401', 'name' => 'Results Analytics I', 'credits' => 4, 'year' => $currentYear],
            ['code' => 'DEMO-RES-402', 'name' => 'Results Analytics II', 'credits' => 3, 'year' => $currentYear],
            ['code' => 'DEMO-RES-403', 'name' => 'Academic Research', 'credits' => 2, 'year' => $currentYear],
            ['code' => 'DEMO-RES-404', 'name' => 'Applied Assessment', 'credits' => 3, 'year' => $currentYear],
            ['code' => 'DEMO-RES-405', 'name' => 'Foundation Studies', 'credits' => 3, 'year' => $previousYear],
            ['code' => 'DEMO-RES-406', 'name' => 'Advanced Studies', 'credits' => 3, 'year' => $currentYear],
        ];

        $courses = collect($courseDefinitions)->mapWithKeys(function (array $definition) use ($primary, $lecturer) {
            $course = Course::where(['university_id' => $primary->university_id, 'code' => $definition['code']])->first();
            if (!$course) {
                $course = Course::create([
                    'university_id' => $primary->university_id,
                    'department_id' => $primary->department_id,
                    'lecturer_id' => $lecturer->id,
                    'code' => $definition['code'],
                    'name' => $definition['name'],
                    'credits' => $definition['credits'],
                    'year' => $primary->year,
                    'semester' => '1',
                    'academic_year' => $definition['year'],
                    'type' => 'core',
                    'hours_per_week' => 3,
                    'status' => 'active',
                ]);
            } elseif ((int) $course->university_id !== (int) $primary->university_id || (int) $course->department_id !== (int) $primary->department_id || (int) $course->lecturer_id !== (int) $lecturer->id) {
                throw new \RuntimeException("Synthetic results course conflict: {$definition['code']}.");
            }

            return [$definition['code'] => $course];
        });

        $enroll = function (Student $student, Course $course, string $semester, string $academicYear) use ($lecturer): void {
            if (!Enrollment::where(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $semester, 'academic_year' => $academicYear])->exists()) {
                Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturer->id, 'semester' => $semester, 'academic_year' => $academicYear, 'status' => 'enrolled', 'enrollment_date' => now()]);
            }
        };

        $createResult = function (Student $student, Course $course, string $semester, string $academicYear, array $scores, string $reference, string $status = 'published') use ($enroll): void {
            $enroll($student, $course, $semester, $academicYear);
            // Gradebook fields only (CA 40 / exam 60), from the same synthetic score profile.
            $average = round(array_sum($scores) / count($scores), 2);
            $scores = ['ca_score' => round($average * 0.4, 2), 'exam_score' => round($average - round($average * 0.4, 2), 2), 'approval_stage' => $status === 'published' ? 'published' : 'draft'];
            $result = Result::where(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $semester, 'academic_year' => $academicYear])->first();
            if (!$result) {
                $result = Result::create(array_merge(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $semester, 'academic_year' => $academicYear], $scores, [
                    'lecturer_id' => $course->lecturer_id,
                    'credit_hours' => $course->credits,
                    'status' => $status,
                    'published_at' => $status === 'published' ? now() : null,
                    'remarks' => $reference,
                ]));
                $result->calculateTotal();
                $result->save();
            }
        };

        $a = $students[0];
        $b = $students[1];
        $c = $students[2];
        $strong = ['assignment_score' => 90, 'midterm_score' => 85, 'final_score' => 90, 'practical_score' => 95];
        $good = ['assignment_score' => 65, 'midterm_score' => 62, 'final_score' => 60, 'practical_score' => 64];
        $failed = ['assignment_score' => 20, 'midterm_score' => 25, 'final_score' => 15, 'practical_score' => 10];
        $low = ['assignment_score' => 45, 'midterm_score' => 42, 'final_score' => 40, 'practical_score' => 44];

        $createResult($a, $courses['DEMO-RES-401'], '1', $currentYear, $strong, 'DEMO-RES-A-001');
        $createResult($a, $courses['DEMO-RES-402'], '1', $currentYear, $strong, 'DEMO-RES-A-002');
        $createResult($a, $courses['DEMO-RES-403'], '1', $currentYear, $good, 'DEMO-RES-A-003');
        $createResult($a, $courses['DEMO-RES-404'], '1', $currentYear, $strong, 'DEMO-RES-A-004');
        $createResult($b, $courses['DEMO-RES-401'], '1', $currentYear, $good, 'DEMO-RES-B-001');
        $createResult($b, $courses['DEMO-RES-402'], '1', $currentYear, $good, 'DEMO-RES-B-002');
        $createResult($b, $courses['DEMO-RES-403'], '1', $currentYear, $failed, 'DEMO-RES-B-003');
        $createResult($c, $courses['DEMO-RES-405'], '1', $previousYear, $low, 'DEMO-RES-C-S1-001');
        $createResult($c, $courses['DEMO-RES-406'], '1', $currentYear, $strong, 'DEMO-RES-C-S2-001');
        $createResult($c, $courses['DEMO-RES-403'], '1', $currentYear, $good, 'DEMO-RES-C-DRAFT-001', 'draft');
    }
}
