<?php

namespace App\Services\Academic;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\ParentChildLink;
use App\Models\Student;
use App\Models\User;
use App\Services\Notifications\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const STATUSES = ['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'excused' => 'Excused'];

    public function __construct(private readonly Notifier $notifier)
    {
    }

    public function openSession(Lecturer $lecturer, Course $course, array $data, string $academicYear, string $semester): AttendanceSession
    {
        if ($course->lecturer_id !== $lecturer->id) {
            abort(403, 'You can only take attendance for courses allocated to you.');
        }
        $existing = AttendanceSession::where('course_id', $course->id)->whereDate('date', $data['date'])
            ->where('starts_at', $data['starts_at'] ?? null)->first();
        if ($existing) {
            return $existing;
        }

        return AttendanceSession::create([
            'university_id' => $course->university_id,
            'course_id' => $course->id,
            'lecturer_id' => $lecturer->id,
            'date' => $data['date'],
            'starts_at' => $data['starts_at'] ?? null,
            'topic' => $data['topic'] ?? null,
            'semester' => $semester,
            'academic_year' => $academicYear,
        ]);
    }

    /** @return array<int, int> ids of registered students */
    public function rosterIds(AttendanceSession $session): array
    {
        return Enrollment::where('course_id', $session->course_id)->where('academic_year', $session->academic_year)
            ->where('semester', $session->semester)->where('status', 'enrolled')->pluck('student_id')->map(fn ($i) => (int) $i)->all();
    }

    /**
     * First marking of a register. Once a register is closed, changes must go
     * through correct(), which records who changed what and why.
     *
     * @param array<int|string, string> $statuses keyed by student id
     */
    public function mark(AttendanceSession $session, array $statuses, User $by): int
    {
        if ($session->closed_at) {
            throw ValidationException::withMessages(['statuses' => 'This register is closed. Use a correction to change a record.']);
        }
        $roster = $this->rosterIds($session);
        $count = 0;
        DB::transaction(function () use ($session, $statuses, $roster, &$count) {
            foreach ($statuses as $studentId => $status) {
                if (! array_key_exists($status, self::STATUSES)) {
                    throw ValidationException::withMessages(['statuses' => 'Unknown attendance status.']);
                }
                if (! in_array((int) $studentId, $roster, true)) {
                    throw ValidationException::withMessages(['statuses' => 'One of the students is not registered for this course.']);
                }
                Attendance::updateOrCreate(
                    ['attendance_session_id' => $session->id, 'student_id' => (int) $studentId],
                    ['course_id' => $session->course_id, 'lecturer_id' => $session->lecturer_id ?? $session->course->lecturer_id, 'date' => $session->date, 'status' => $status, 'marked_by' => 'lecturer', 'marked_at' => now(), 'ip_address' => request()->ip()]
                );
                $count++;
            }
            $session->update(['closed_at' => now()]);
        });
        ActivityLog::log('attendance.marked', "Marked {$count} attendance record(s) for {$session->course->code} on {$session->date->toDateString()}", ['entity_type' => AttendanceSession::class, 'entity_id' => $session->id]);
        $this->alertLowAttendance($session->course, $session->academic_year, $session->semester);

        return $count;
    }

    public function correct(Attendance $record, string $newStatus, string $reason, User $by): AttendanceCorrection
    {
        if (! array_key_exists($newStatus, self::STATUSES)) {
            throw ValidationException::withMessages(['status' => 'Unknown attendance status.']);
        }
        if ($record->status === $newStatus) {
            throw ValidationException::withMessages(['status' => 'The record already has that status.']);
        }

        return DB::transaction(function () use ($record, $newStatus, $reason, $by) {
            $correction = AttendanceCorrection::create(['attendance_id' => $record->id, 'changed_by' => $by->id, 'old_status' => $record->status, 'new_status' => $newStatus, 'reason' => $reason]);
            $old = $record->status;
            $record->update(['status' => $newStatus, 'marked_by' => $by->isUniversityAdmin() ? 'admin' : 'lecturer']);
            ActivityLog::log('attendance.corrected', "Attendance #{$record->id} changed from {$old} to {$newStatus}: {$reason}", ['entity_type' => Attendance::class, 'entity_id' => $record->id, 'old_values' => ['status' => $old], 'new_values' => ['status' => $newStatus], 'severity' => 'warning']);

            return $correction;
        });
    }

    /**
     * Attendance percentage. Excused absences are left out of the denominator;
     * late arrivals count as attended unless the institution says otherwise.
     *
     * @return array{total: int, present: int, late: int, absent: int, excused: int, percentage: ?float}
     */
    public function summary(Student $student, ?int $courseId = null, ?string $academicYear = null, ?string $semester = null): array
    {
        $q = Attendance::where('student_id', $student->id)->whereNotNull('attendance_session_id');
        if ($courseId) {
            $q->where('course_id', $courseId);
        }
        if ($academicYear) {
            $q->whereHas('session', fn ($s) => $s->where('academic_year', $academicYear)->when($semester, fn ($s) => $s->where('semester', $semester)));
        }
        $counts = $q->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();

        return self::tally($counts, (bool) ($student->university?->setting('late_counts_as_present') ?? true));
    }

    /**
     * The one attendance formula used everywhere (student, parent, lecturer,
     * admin, reports): excused records are left out of the denominator, late
     * arrivals count as attended when the institution says so.
     *
     * @param array<string, int> $counts status => count
     * @return array{total: int, present: int, late: int, absent: int, excused: int, percentage: ?float}
     */
    public static function tally(array $counts, bool $lateCounts = true): array
    {
        $present = (int) ($counts['present'] ?? 0);
        $late = (int) ($counts['late'] ?? 0);
        $absent = (int) ($counts['absent'] ?? 0) + (int) ($counts['medical'] ?? 0);
        $excused = (int) ($counts['excused'] ?? 0);
        $attended = $present + ($lateCounts ? $late : 0);
        $denominator = $present + $late + $absent;

        return [
            'total' => $present + $late + $absent + $excused,
            'present' => $present, 'late' => $late, 'absent' => $absent, 'excused' => $excused,
            'percentage' => $denominator > 0 ? round($attended / $denominator * 100, 1) : null,
        ];
    }

    /** Notify students (and their consenting guardians) whose attendance dropped below the threshold. */
    public function alertLowAttendance(Course $course, string $academicYear, string $semester): int
    {
        $threshold = (float) ($course->university?->setting('attendance_threshold') ?? 75);
        $sessions = AttendanceSession::where('course_id', $course->id)->where('academic_year', $academicYear)->where('semester', $semester)->whereNotNull('closed_at')->count();
        if ($sessions < 3) {
            return 0; // too early in the term for a meaningful percentage
        }
        $alerts = 0;
        $students = Student::whereIn('id', Enrollment::where('course_id', $course->id)->where('academic_year', $academicYear)->where('semester', $semester)->where('status', 'enrolled')->pluck('student_id'))->get();
        foreach ($students as $student) {
            $pct = $this->summary($student, $course->id, $academicYear, $semester)['percentage'];
            if ($pct === null || $pct >= $threshold) {
                continue;
            }
            $key = "attendance-low:{$course->id}:{$academicYear}:{$semester}";
            if ($this->notifier->send($student->user_id, 'attendance', 'Low attendance warning',
                "Your attendance in {$course->code} is {$pct}%, below the required {$threshold}%.",
                ['type' => 'warning', 'url' => route('student.attendance'), 'dedupe_key' => $key])) {
                $alerts++;
            }
            if (! $course->university?->setting('notify_parents_attendance')) {
                continue; // the institution chose not to alert parents about attendance
            }
            $guardianUserIds = ParentChildLink::where('student_id', $student->id)->active()
                ->join('parents', 'parents.id', '=', 'parent_child_links.parent_id')->pluck('parents.user_id');
            foreach ($guardianUserIds as $uid) {
                $this->notifier->send($uid, 'attendance', 'Attendance alert',
                    "{$student->user->name}'s attendance in {$course->code} is {$pct}%, below the required {$threshold}%.",
                    ['type' => 'warning', 'url' => route('parent.attendance-reports'), 'dedupe_key' => $key . ':' . $student->id]);
            }
        }

        return $alerts;
    }
}
