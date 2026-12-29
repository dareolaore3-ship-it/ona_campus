<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Invoice;
use App\Models\Programme;
use App\Models\Student;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\GpaCalculator;
use App\Services\Academic\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentRecordsController extends Controller
{
    use ActsForInstitution;

    public const STATUS_ACTIONS = [
        'promote' => 'Promote to next level',
        'repeat' => 'Repeat current level',
        'suspend' => 'Suspend',
        'reactivate' => 'Reactivate',
        'withdraw' => 'Withdraw',
        'transfer' => 'Transfer out',
        'graduate' => 'Graduate',
    ];

    public function show(Student $student, GpaCalculator $gpa, GradingService $grading, AttendanceService $attendance)
    {
        $student->load(['user', 'department', 'programme', 'enrollments.course']);
        $scale = $grading->defaultScale($student->university_id);
        $terms = $gpa->termSummaries($student);
        $cgpa = $gpa->cgpa($student);

        return view('academics.student-show', [
            'student' => $student,
            'terms' => $terms,
            'cgpa' => $cgpa,
            'scale' => $scale,
            'classification' => $gpa->classification($cgpa, $scale?->max_point ?? 5),
            'attendance' => $attendance->summary($student),
            'invoices' => Invoice::where('student_id', $student->id)->latest()->get(),
            'history' => collect($student->academic_history ?? [])->reverse()->values(),
            'programmes' => Programme::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'actions' => self::STATUS_ACTIONS,
        ]);
    }

    public function assign(Request $request, Student $student)
    {
        $id = $this->institutionId();
        $data = $request->validate([
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('university_id', $id)],
            'programme_id' => ['nullable', Rule::exists('programmes', 'id')->where('university_id', $id)],
        ]);
        $old = $student->only(['department_id', 'programme_id']);
        $student->update($data);
        $student->user?->update(['department_id' => $data['department_id'] ?? null]);
        $this->appendHistory($student, 'assignment', 'Department/programme changed');
        $this->logActivity('students.assignment', "Student {$student->student_id} reassigned", Student::class, $student->id, $old, $data);

        return $this->success('Student assignment updated.');
    }

    public function changeStatus(Request $request, Student $student)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(self::STATUS_ACTIONS))],
            'note' => 'required|string|max:500',
        ]);
        $old = $student->only(['year', 'semester', 'enrollment_status']);
        $maxLevel = $student->programme?->duration_years ?? 6;
        $changes = match ($data['action']) {
            'promote' => (int) $student->year >= min(6, $maxLevel) ? null : ['year' => (string) ((int) $student->year + 1), 'semester' => '1'],
            'repeat' => ['semester' => '1'],
            'suspend' => ['enrollment_status' => 'suspended'],
            'reactivate' => ['enrollment_status' => 'active'],
            'withdraw' => ['enrollment_status' => 'inactive'],
            'transfer' => ['enrollment_status' => 'transferred'],
            'graduate' => ['enrollment_status' => 'graduated'],
        };
        if ($changes === null) {
            return $this->error('The student is already at the final level of the programme. Graduate them instead.');
        }
        DB::transaction(function () use ($student, $changes, $data) {
            $student->update($changes);
            $this->appendHistory($student, $data['action'], $data['note']);
        });
        $this->logActivity('students.status_changed', "Student {$student->student_id}: {$data['action']} — {$data['note']}", Student::class, $student->id, $old, $changes);

        return $this->success(self::STATUS_ACTIONS[$data['action']] . ' recorded.');
    }

    public function bulkPromote(Request $request)
    {
        $id = $this->institutionId();
        $data = $request->validate([
            'department_id' => ['required', Rule::exists('departments', 'id')->where('university_id', $id)],
            'year' => 'required|in:1,2,3,4,5',
            'confirm' => 'accepted',
        ]);
        $students = Student::where('department_id', $data['department_id'])->where('year', $data['year'])->where('enrollment_status', 'active')->get();
        DB::transaction(function () use ($students) {
            foreach ($students as $student) {
                $student->update(['year' => (string) ((int) $student->year + 1), 'semester' => '1']);
                $this->appendHistory($student, 'promote', 'Bulk end-of-session promotion');
            }
        });
        $this->logActivity('students.bulk_promoted', "Promoted {$students->count()} student(s) from level {$data['year']}", Department::class, (int) $data['department_id']);

        return $this->success("{$students->count()} active student(s) promoted to level " . ((int) $data['year'] + 1) . '.');
    }

    private function appendHistory(Student $student, string $event, string $note): void
    {
        $history = $student->academic_history ?? [];
        $history[] = ['event' => $event, 'note' => $note, 'year' => $student->year, 'status' => $student->enrollment_status, 'by' => auth()->user()?->name, 'at' => now()->toDateTimeString()];
        $student->forceFill(['academic_history' => $history])->save();
    }
}
