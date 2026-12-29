<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use App\Services\Academic\AcademicCalendar;
use App\Services\Academic\AttendanceService;
use Illuminate\Http\Request;

class LecturerRegisterController extends Controller
{
    private function lecturer()
    {
        $lecturer = auth()->user()->lecturer;
        abort_unless($lecturer, 403, 'Lecturer profile not found.');

        return $lecturer;
    }

    public function index(AcademicCalendar $calendar)
    {
        $lecturer = $this->lecturer();
        $courses = Course::where('lecturer_id', $lecturer->id)->notArchived()->orderBy('code')->get();
        $sessions = AttendanceSession::with('course')->where('lecturer_id', $lecturer->id)->withCount('records')->orderByDesc('date')->limit(30)->get();

        return view('lecturer.registers', ['courses' => $courses, 'sessions' => $sessions, 'today' => now()->toDateString(),
            'academicYear' => $calendar->currentAcademicYear($lecturer->university_id)]);
    }

    public function open(Request $request, Course $course, AttendanceService $service, AcademicCalendar $calendar)
    {
        abort_unless($course->lecturer_id === $this->lecturer()->id, 403);
        $data = $request->validate([
            'date' => 'required|date|before_or_equal:today',
            'starts_at' => 'nullable|date_format:H:i',
            'topic' => 'nullable|string|max:255',
        ]);
        $year = $course->academic_year ?? $calendar->currentAcademicYear($course->university_id);
        $semester = $course->semester ?? $calendar->currentSemester($course->university_id);
        $session = $service->openSession($this->lecturer(), $course, $data, $year, $semester);

        return redirect()->route('lecturer.registers.show', $session);
    }

    public function show(AttendanceSession $session, AttendanceService $service)
    {
        abort_unless($session->lecturer_id === $this->lecturer()->id, 403);
        $students = Student::with('user')->whereIn('id', $service->rosterIds($session))->orderBy('student_id')->get();
        $records = $session->records()->with('corrections')->get()->keyBy('student_id');

        return view('lecturer.register-show', ['session' => $session->load('course'), 'students' => $students, 'records' => $records, 'statuses' => AttendanceService::STATUSES]);
    }

    public function mark(Request $request, AttendanceSession $session, AttendanceService $service)
    {
        abort_unless($session->lecturer_id === $this->lecturer()->id, 403);
        $data = $request->validate(['statuses' => 'required|array|min:1', 'statuses.*' => 'required|string']);
        $count = $service->mark($session, $data['statuses'], auth()->user());

        return redirect()->route('lecturer.registers.show', $session)->with('success', "Register saved for {$count} student(s).");
    }

    public function correct(Request $request, Attendance $attendance, AttendanceService $service)
    {
        abort_unless($attendance->session && $attendance->session->lecturer_id === $this->lecturer()->id, 403);
        $data = $request->validate(['status' => 'required|in:' . implode(',', array_keys(AttendanceService::STATUSES)), 'reason' => 'required|string|min:5|max:500']);
        $service->correct($attendance, $data['status'], $data['reason'], auth()->user());

        return back()->with('success', 'Attendance corrected and recorded in the audit trail.');
    }
}
