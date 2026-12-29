<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ParentChildLink;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Services\PaymentCalculationService;
use Illuminate\Database\Seeder;

class DemonstrationPaymentSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        $students = Student::whereIn('student_id', ['STU-2024-001', 'STU-2024-002', 'STU-2024-003'])
            ->orderBy('student_id')
            ->get()
            ->keyBy('student_id');
        $parent = User::where('email', 'demo.parent@edusyn.com')->firstOrFail()->parent;
        $academicYear = now()->year . '-' . (now()->year + 1);

        foreach ($students as $student) {
            $course = Course::where(['university_id' => $student->university_id, 'code' => 'DEMO-PAY-' . substr($student->student_id, -3)])->first();
            if (!$course) {
                $course = Course::create([
                    'university_id' => $student->university_id,
                    'department_id' => $student->department_id,
                    'code' => 'DEMO-PAY-' . substr($student->student_id, -3),
                    'name' => 'Demonstration Fee Enrollment ' . $student->student_id,
                    'credits' => 3,
                    'year' => $student->year,
                    'semester' => $student->semester,
                    'academic_year' => $academicYear,
                    'type' => 'core',
                    'hours_per_week' => 2,
                    'status' => 'active',
                ]);
            } elseif ((int) $course->university_id !== (int) $student->university_id || (int) $course->department_id !== (int) $student->department_id) {
                throw new \RuntimeException("Synthetic payment course conflict: {$course->code}.");
            }

            if (!Enrollment::where(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $student->semester, 'academic_year' => $academicYear])->exists()) {
                Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $student->semester, 'academic_year' => $academicYear, 'status' => 'enrolled', 'enrollment_date' => now()]);
            }
        }

        $secondStudent = $students->get('STU-2024-002');
        if ($secondStudent) {
            if (!ParentChildLink::where(['parent_id' => $parent->id, 'student_id' => $secondStudent->id])->exists()) {
                ParentChildLink::create(['parent_id' => $parent->id, 'student_id' => $secondStudent->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now(), 'rejected_at' => null]);
            }
        }

        $linkedStudentIds = $parent->students()->pluck('students.id');

        $records = [
            ['reference_number' => 'DEMO-PAY-001', 'student_id' => 'STU-2024-001', 'type' => 'tuition', 'amount' => 50000, 'paid_amount' => 50000, 'due_date' => now()->subDays(10), 'paid_date' => now()->subDays(12), 'payment_method' => 'Bank transfer'],
            ['reference_number' => 'DEMO-PAY-002', 'student_id' => 'STU-2024-002', 'type' => 'tuition', 'amount' => 75000, 'paid_amount' => 40000, 'due_date' => now()->addDays(20), 'paid_date' => now()->subDays(2), 'payment_method' => 'POS'],
            ['reference_number' => 'DEMO-PAY-003', 'student_id' => 'STU-2024-003', 'type' => 'hostel', 'amount' => 60000, 'paid_amount' => 0, 'due_date' => now()->subDays(5), 'paid_date' => null, 'payment_method' => null],
            ['reference_number' => 'DEMO-PAY-004', 'student_id' => 'STU-2024-001', 'type' => 'library', 'amount' => 350, 'paid_amount' => 200, 'due_date' => now()->addDays(15), 'paid_date' => now()->subDay(), 'payment_method' => 'Cashier'],
        ];

        $calculator = app(PaymentCalculationService::class);
        foreach ($records as $record) {
            $student = $students->get($record['student_id']);
            $calculation = $calculator->calculate($record['amount'], $record['paid_amount'], $record['due_date']);

            $existingPayment = Payment::where('transaction_id', $record['reference_number'])->first();
            if ($existingPayment) {
                if ((int) $existingPayment->student_id !== (int) $student->id) {
                    throw new \RuntimeException("Synthetic payment transaction conflict: {$record['reference_number']}.");
                }
                continue;
            }

            if (Payment::where('reference_number', $record['reference_number'])->exists()) {
                throw new \RuntimeException("Synthetic payment reference conflict: {$record['reference_number']}.");
            }

            if (!$existingPayment) {
                Payment::create([
                    'student_id' => $student->id,
                    'parent_id' => $linkedStudentIds->contains($student->id) ? $parent->id : null,
                    'transaction_id' => $record['reference_number'],
                    'reference_number' => $record['reference_number'],
                    'type' => $record['type'],
                    'amount' => $record['amount'],
                    'paid_amount' => $record['paid_amount'],
                    'balance' => $calculation['balance'],
                    'status' => $calculation['status'],
                    'semester' => $student->semester,
                    'academic_year' => $academicYear,
                    'due_date' => $record['due_date'],
                    'paid_date' => $record['paid_date'],
                    'payment_method' => $record['payment_method'],
                    'description' => 'Demonstration fee record',
                ]);
            }
        }
    }
}
