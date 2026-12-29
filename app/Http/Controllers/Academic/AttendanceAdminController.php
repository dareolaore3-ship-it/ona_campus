<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use App\Services\Academic\AcademicCalendar;
use App\Services\Academic\AttendanceService;
use Illuminate\Http\Request;

class AttendanceAdminController extends Controller
{
    use ActsForInstitution;

    public function report(Request $request, AttendanceService $attendance, AcademicCalendar $calendar)
    {
        $id = $this->institutionId();
        $year = $request->input('academic_year', $calendar->currentAcademicYear($id));
        $semester = $request->input('semester', $calendar->currentSemester($id));
        $courses = Course::notArchived()->orderBy('code')->get();
        $course = $request->filled('course') ? Course::findOrFail($request->integer('course')) : $courses->first();
        $rows = collect();
        $sessions = collect();
        if ($course) {
            $sessions = AttendanceSession::where('course_id', $course->id)->where('academic_year', $year)->where('semester', $semester)->orderByDesc('date')->withCount(['records as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late'])])->get();
            $students = Student::with('user')->whereIn('id', \App\Models\Enrollment::where('course_id', $course->id)->where('academic_year', $year)->where('semester', $semester)->where('status', 'enrolled')->pluck('student_id'))->get();
            $rows = $students->map(fn ($s) => ['student' => $s, 'summary' => $attendance->summary($s, $course->id, $year, $semester)])->sortBy(fn ($r) => $r['summary']['percentage'] ?? 101)->values();
        }
        $threshold = (float) $this->institution()->setting('attendance_threshold');

        if ($request->input('format') === 'csv' && $course) {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Student ID', 'Name', 'Present', 'Late', 'Absent', 'Excused', 'Attendance %']);
                foreach ($rows as $r) {
                    fputcsv($out, [$r['student']->student_id, $r['student']->user->name, $r['summary']['present'], $r['summary']['late'], $r['summary']['absent'], $r['summary']['excused'], $r['summary']['percentage'] ?? '']);
                }
                fclose($out);
            }, "attendance-{$course->code}-{$year}-S{$semester}.csv", ['Content-Type' => 'text/csv']);
        }

        return view('academics.attendance-report', compact('courses', 'course', 'rows', 'sessions', 'year', 'semester', 'threshold'));
    }

    public function session(AttendanceSession $session)
    {
        $session->load(['course', 'records.student.user', 'records.corrections.changer']);

        return view('academics.attendance-session', ['session' => $session, 'statuses' => AttendanceService::STATUSES, 'correctRoute' => 'universityadmin.attendance.correct']);
    }

    public function correct(Request $request, Attendance $attendance, AttendanceService $service)
    {
        $this->assertInstitution($attendance->course?->university_id);
        $data = $request->validate(['status' => 'required|in:' . implode(',', array_keys(AttendanceService::STATUSES)), 'reason' => 'required|string|min:5|max:500']);
        $service->correct($attendance, $data['status'], $data['reason'], auth()->user());

        return $this->success('Attendance corrected. The change is recorded with your name and reason.');
    }
}
