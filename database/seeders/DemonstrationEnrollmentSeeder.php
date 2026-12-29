<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Seeder;

class DemonstrationEnrollmentSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        $primary = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $academicYear = now()->year . '-' . (now()->year + 1);
        $courses = Course::where('university_id', $primary->university_id)
            ->whereIn('code', ['DEMO-TT-101', 'DEMO-TT-102', 'DEMO-TT-103'])
            ->get();

        if ($courses->pluck('code')->unique()->count() !== 3 || $courses->count() !== 3) {
            throw new \RuntimeException('Synthetic timetable courses are missing or ambiguous; run the timetable seeder first.');
        }

        foreach ($courses as $course) {
            if (!Enrollment::where(['student_id' => $primary->id, 'course_id' => $course->id, 'semester' => $course->semester, 'academic_year' => $academicYear])->exists()) {
                Enrollment::create(['student_id' => $primary->id, 'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id, 'semester' => $course->semester, 'academic_year' => $academicYear, 'status' => 'enrolled', 'enrollment_date' => now()]);
            }
        }

        $matchingRegistrationCourses = Course::where(['university_id' => $primary->university_id, 'code' => 'DEMO-REG-104'])->get();
        if ($matchingRegistrationCourses->count() > 1) {
            throw new \RuntimeException('Synthetic registration course identity is ambiguous: DEMO-REG-104.');
        }
        $availableCourse = $matchingRegistrationCourses->first();
        if (!$availableCourse) {
            $availableCourse = Course::create([
                'university_id' => $primary->university_id,
                'department_id' => $primary->department_id,
                'lecturer_id' => $courses->first()?->lecturer_id,
                'code' => 'DEMO-REG-104',
                'name' => 'Course Registration Demonstration',
                'credits' => 3,
                'year' => $primary->year,
                'semester' => $primary->semester,
                'academic_year' => $academicYear,
                'type' => 'core',
                'hours_per_week' => 2,
                'status' => 'active',
            ]);
        } elseif ((int) $availableCourse->department_id !== (int) $primary->department_id) {
            throw new \RuntimeException('Synthetic registration course conflict: DEMO-REG-104.');
        }

        $peer = Student::where('university_id', $primary->university_id)
            ->where('department_id', $primary->department_id)
            ->where('year', $primary->year)
            ->where('semester', $primary->semester)
            ->whereKeyNot($primary->id)
            ->first();
        $sharedCourse = $courses->firstWhere('code', 'DEMO-TT-101');

        if ($peer && $sharedCourse) {
            if (!Enrollment::where(['student_id' => $peer->id, 'course_id' => $sharedCourse->id, 'semester' => $sharedCourse->semester, 'academic_year' => $academicYear])->exists()) {
                Enrollment::create(['student_id' => $peer->id, 'course_id' => $sharedCourse->id, 'lecturer_id' => $sharedCourse->lecturer_id, 'semester' => $sharedCourse->semester, 'academic_year' => $academicYear, 'status' => 'enrolled', 'enrollment_date' => now()]);
            }
        }
    }
}
