<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Seeder;

class DemonstrationAttendanceSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $courses = Course::where('university_id', $student->university_id)
            ->whereIn('code', ['DEMO-TT-101', 'DEMO-TT-102', 'DEMO-TT-103'])
            ->with('lecturer')
            ->orderBy('code')
            ->get();

        if ($courses->pluck('code')->unique()->count() !== 3 || $courses->count() !== 3) {
            throw new \RuntimeException('Synthetic timetable courses are missing or ambiguous; run the timetable seeder first.');
        }

        $statuses = ['present', 'absent', 'present'];
        foreach ($courses as $index => $course) {
            if (!$course->lecturer || !$course->enrollments()
                ->where('student_id', $student->id)
                ->where('status', 'enrolled')
                ->where('semester', $course->semester)
                ->where('academic_year', $course->academic_year)
                ->exists()) {
                throw new \RuntimeException("Demo attendance prerequisites are missing for {$course->code}.");
            }

            $date = now()->subDays($index + 1)->toDateString();
            if (!Attendance::where(['student_id' => $student->id, 'course_id' => $course->id, 'date' => $date])->exists()) {
                Attendance::create([
                    'student_id' => $student->id,
                    'course_id' => $course->id,
                    'lecturer_id' => $course->lecturer_id,
                    'date' => $date,
                    'status' => $statuses[$index],
                    'remarks' => 'Demonstration attendance record',
                    'marked_by' => 'lecturer',
                    'marked_at' => now(),
                ]);
            }
        }
    }
}
