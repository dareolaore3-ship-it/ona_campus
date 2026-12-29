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
        $ids = $this->scopeIds($user, $department);
        $departmentQuery = fn ($query) => $ids !== null ? $query->whereIn('department_id', $ids ?: [0]) : $query;
        $scopeName = $user->hasRole(\App\Models\Role::FACULTY_OFFICER) && $user->faculty_id ? 'Faculty: ' . app(\App\Services\Academic\OfficerScope::class)->scopeLabel($user) : null;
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

        return view('dashboard.officer', compact('stats', 'department', 'courses', 'unassignedCourses', 'recentStudents', 'term', 'scopeName'));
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
        $user = auth()->user();
        $lecturers = $user->hasRole(\App\Models\Role::HOD) && $department
            ? Lecturer::with('user')->where('university_id', $user->university_id)->where('department_id', $department->id)->get()->sortBy(fn ($l) => $l->user?->name)->values()
            : collect();
        return view('officer.records', ['title' => 'Department Courses', 'type' => 'courses', 'records' => $courses, 'department' => $department, 'lecturers' => $lecturers]);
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

    /** Department ids the officer is limited to, or null for a read-only institution-wide view (faculty officer without a faculty). */
    private function scopeIds($user, ?Department $department): ?array
    {
        if ($department) {
            return [$department->id];
        }
        if ($user->hasRole(\App\Models\Role::FACULTY_OFFICER) && $user->faculty_id) {
            return app(\App\Services\Academic\OfficerScope::class)->departmentIds($user);
        }

        return null;
    }

    private function scoped($query, ?Department $department)
    {
        $user = auth()->user();
        $query->where('university_id', $user->university_id);
        $ids = $this->scopeIds($user, $department);

        return $ids !== null ? $query->whereIn('department_id', $ids ?: [0]) : $query;
    }
}
