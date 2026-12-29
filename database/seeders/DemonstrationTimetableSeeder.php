<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\Timetable;
use Illuminate\Database\Seeder;

class DemonstrationTimetableSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $lecturer = Lecturer::where('university_id', $student->university_id)
            ->whereHas('user', fn ($query) => $query->where('email', 'lecturer@edusyn.com'))
            ->first();
        $lecturer ??= Lecturer::where('university_id', $student->university_id)
            ->where('employee_id', 'EMP-DEMO-001')->first();
        $lecturer ?? throw new \RuntimeException('No compatible demonstration lecturer profile exists.');
        $department = Department::whereKey($student->department_id)->where('university_id', $student->university_id)->firstOrFail();
        if ((int) $lecturer->department_id !== (int) $department->id) {
            throw new \RuntimeException('Synthetic timetable lecturer and department ownership conflict.');
        }
        $academicYear = now()->year . '-' . (now()->year + 1);

        $definitions = [
            ['code' => 'DEMO-TT-101', 'name' => 'Academic Foundations', 'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '11:00', 'venue' => 'Lecture Hall A'],
            ['code' => 'DEMO-TT-102', 'name' => 'Applied Computing', 'day' => 'Tuesday', 'start_time' => '13:00', 'end_time' => '15:00', 'venue' => 'ICT Laboratory'],
            ['code' => 'DEMO-TT-103', 'name' => 'Research Methods', 'day' => 'Thursday', 'start_time' => '10:00', 'end_time' => '12:00', 'venue' => 'Seminar Room 1'],
        ];

        foreach ($definitions as $definition) {
            $matchingCourses = Course::where('university_id', $student->university_id)
                ->where('code', $definition['code'])
                ->get();
            if ($matchingCourses->count() > 1) {
                throw new \RuntimeException("Synthetic timetable course identity is ambiguous: {$definition['code']}.");
            }
            $course = $matchingCourses->first();
            if (!$course) {
                $course = Course::create([
                    'university_id' => $student->university_id,
                    'department_id' => $department->id,
                    'lecturer_id' => $lecturer->id,
                    'code' => $definition['code'],
                    'name' => $definition['name'],
                    'credits' => 3,
                    'year' => $student->year,
                    'semester' => $student->semester,
                    'academic_year' => $academicYear,
                    'type' => 'core',
                    'hours_per_week' => 2,
                    'status' => 'active',
                ]);
            } elseif ((int) $course->university_id !== (int) $student->university_id || (int) $course->department_id !== (int) $department->id || (int) $course->lecturer_id !== (int) $lecturer->id) {
                throw new \RuntimeException("Synthetic timetable course conflict: {$definition['code']}.");
            }

            $enrollment = Enrollment::where(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $student->semester, 'academic_year' => $academicYear])->first();
            if (!$enrollment) {
                Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturer->id, 'semester' => $student->semester, 'academic_year' => $academicYear, 'status' => 'enrolled', 'enrollment_date' => now()]);
            }

            $entriesForCourse = Timetable::where('course_id', $course->id)->get();
            $entryIds = $entriesForCourse->modelKeys();
            $conflictingEntries = Timetable::where('day', $definition['day'])
                ->where('academic_year', $academicYear)
                ->when($entryIds, fn ($query) => $query->whereNotIn('id', $entryIds))
                ->where(function ($query) use ($definition) {
                    $query->where('start_time', '<', $definition['end_time'])
                        ->where('end_time', '>', $definition['start_time']);
                })
                ->where(function ($query) use ($course, $lecturer, $definition) {
                    $query->where('course_id', $course->id)
                        ->orWhere('lecturer_id', $lecturer->id)
                        ->orWhere('venue', $definition['venue']);
                })
                ->get(['id', 'course_id', 'lecturer_id', 'department_id', 'day', 'start_time', 'end_time', 'academic_year', 'venue']);

            if ($conflictingEntries->isNotEmpty()) {
                throw new \RuntimeException("Demo timetable conflict detected for {$definition['code']}: " . $conflictingEntries->toJson());
            }

            $values = [
                'course_id' => $course->id,
                'lecturer_id' => $lecturer->id,
                'department_id' => $department->id,
                'year' => $student->year,
                'semester' => $student->semester,
                'academic_year' => $academicYear,
                'day' => $definition['day'],
                'start_time' => $definition['start_time'],
                'end_time' => $definition['end_time'],
                'venue' => $definition['venue'],
            ];

            $entry = $entriesForCourse->first();
            if (!$entry) {
                Timetable::create($values);
            } elseif ($entry->lecturer_id != $lecturer->id || $entry->department_id != $department->id) {
                throw new \RuntimeException("Synthetic timetable entry conflict: {$definition['code']}.");
            }
        }
    }
}
