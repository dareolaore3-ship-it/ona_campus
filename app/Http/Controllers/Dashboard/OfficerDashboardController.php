<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\Student;
use App\Models\Lecturer;

class OfficerDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $universityId = $user->university_id;
        $department = $this->departmentFor($user);
        $departmentQuery = fn ($query) => $department ? $query->where('department_id', $department->id) : $query;
        $stats = [
            'students' => $departmentQuery(Student::where('university_id', $universityId))->count(),
            'lecturers' => $departmentQuery(Lecturer::where('university_id', $universityId))->count(),
            'courses' => $departmentQuery(Course::where('university_id', $universityId))->count(),
        ];

        $courses = $departmentQuery(Course::with('lecturer.user')->where('university_id', $universityId))
            ->withCount(['enrollments' => fn ($q) => $q->where('status', 'enrolled')])
            ->where('status', 'active')->orderBy('code')->limit(8)->get();
        $unassignedCourses = $departmentQuery(Course::where('university_id', $universityId))->where('status', 'active')->whereNull('lecturer_id')->count();
        $recentStudents = $departmentQuery(Student::with('user')->where('university_id', $universityId))->latest()->limit(6)->get();
        $term = app(\App\Services\Academic\AcademicCalendar::class)->currentTerm($universityId);

        return view('dashboard.officer', compact('stats', 'department', 'courses', 'unassignedCourses', 'recentStudents', 'term'));
    }

    public function students()
    {
        $department = $this->departmentFor(auth()->user());
        $students = $this->scoped(Student::with('user'), $department)->orderBy('student_id')->paginate(25);
        return view('officer.records', ['title' => 'Department Students', 'type' => 'students', 'records' => $students, 'department' => $department]);
    }

    public function lecturers()
    {
        $department = $this->departmentFor(auth()->user());
        $lecturers = $this->scoped(Lecturer::with('user'), $department)->orderBy('employee_id')->paginate(25);
        return view('officer.records', ['title' => 'Department Lecturers', 'type' => 'lecturers', 'records' => $lecturers, 'department' => $department]);
    }

    public function courses()
    {
        $department = $this->departmentFor(auth()->user());
        $courses = $this->scoped(Course::with(['department', 'lecturer.user']), $department)->latest()->paginate(25);
        return view('officer.records', ['title' => 'Department Courses', 'type' => 'courses', 'records' => $courses, 'department' => $department]);
    }

    private function departmentFor($user): ?Department
    {
        if (!$user->department_id) {
            return null;
        }

        return Department::whereKey($user->department_id)
            ->where('university_id', $user->university_id)
            ->firstOrFail();
    }

    private function scoped($query, ?Department $department)
    {
        $query->where('university_id', auth()->user()->university_id);
        return $department ? $query->where('department_id', $department->id) : $query;
    }
}
