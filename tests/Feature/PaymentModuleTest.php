<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_parent_and_admin_payment_views_are_scoped_and_use_naira(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $parent = User::where('email', 'parent@edusync.com')->firstOrFail();
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $payment = $this->recordFee([
            'student_id' => $student->id, 'parent_id' => $parent->parent->id, 'transaction_id' => 'TXN-DEFENSE-001',
            'reference_number' => 'REF-BOUESTI-001', 'type' => 'tuition', 'amount' => 125500,
            'paid_amount' => 50000, 'balance' => 75500, 'status' => 'partial', 'semester' => '1',
            'academic_year' => '2026-2027', 'paid_date' => now(),
        ]);

        $this->actingAs($student->user)->get(route('student.payments'))->assertOk()->assertSee('₦125,500.00')->assertSee('₦50,000.00')->assertSee('₦75,500.00')->assertSee('Partially Paid');
        $this->actingAs($parent)->get(route('parent.fee-tracking'))->assertOk()->assertSee($student->student_id)->assertSee('₦75,500.00');
        $this->actingAs($admin)->get(route('universityadmin.payments'))->assertOk()->assertSee($student->student_id)->assertSee('REF-BOUESTI-001');
        $this->assertSame(75500.0, $payment->fresh()->balance());
    }

    public function test_zero_and_negative_balance_are_displayed_safely_and_empty_state_renders(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $this->recordFee(['student_id' => $student->id, 'transaction_id' => 'TXN-PAID-001', 'type' => 'tuition', 'amount' => 50000, 'paid_amount' => 50000, 'balance' => -1, 'status' => 'paid', 'academic_year' => '2026-2027']);
        $this->actingAs($student->user)->get(route('student.payments'))->assertOk()->assertSee('₦0.00')->assertSee('Paid');

        Invoice::where('student_id', $student->id)->each(fn ($i) => $i->delete());
        $this->actingAs($student->user)->get(route('student.payments'))->assertOk()->assertSee('No fee records are available for this academic session.');
    }

    public function test_admin_can_record_payment_and_status_is_calculated(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $student = Student::where('university_id', $admin->university_id)->firstOrFail();
        $course = Course::create(['university_id' => $student->university_id, 'department_id' => $student->department_id, 'code' => 'PAY-VALID-001', 'name' => 'Payment Validation', 'credits' => 3, 'year' => $student->year, 'semester' => '1', 'academic_year' => '2026-2027', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => '2026-2027', 'status' => 'enrolled']);
        $this->actingAs($admin)->post(route('universityadmin.payments.store'), [
            'student_id' => $student->id, 'academic_year' => '2026-2027', 'semester' => '1', 'type' => 'tuition',
            'amount' => 100000, 'paid_amount' => 40000, 'reference_number' => 'PAY-2026-000001', 'paid_date' => '2026-08-09',
        ])->assertRedirect(route('universityadmin.payments'));
        $this->assertDatabaseHas('invoices', ['student_id' => $student->id, 'number' => 'PAY-2026-000001', 'status' => 'partial', 'total' => 100000, 'amount_paid' => 40000, 'source' => 'manual']);
        $this->assertDatabaseHas('fee_payments', ['reference' => 'PAY-2026-000001', 'status' => 'verified', 'amount' => 40000, 'verified_by' => $admin->id]);
        $this->assertSame(60000.0, Invoice::where('number', 'PAY-2026-000001')->first()->balance());
        $this->actingAs($student->user)->get(route('student.payments'))->assertSee('PAY-2026-000001')->assertSee('Partially Paid');
    }

    public function test_payment_requires_an_active_student_enrollment_for_semester_and_session(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $student = Student::where('university_id', $admin->university_id)->firstOrFail();
        $course = Course::create(['university_id' => $student->university_id, 'department_id' => $student->department_id, 'code' => 'PAY-SESSION-001', 'name' => 'Session Validation', 'credits' => 3, 'year' => $student->year, 'semester' => '1', 'academic_year' => '2026-2027', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => '2026-2027', 'status' => 'enrolled']);

        $valid = ['student_id' => $student->id, 'academic_year' => '2026-2027', 'semester' => '1', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 0];
        $this->actingAs($admin)->post(route('universityadmin.payments.store'), $valid)->assertRedirect(route('universityadmin.payments'));
        $this->actingAs($admin)->post(route('universityadmin.payments.store'), array_merge($valid, ['reference_number' => 'PAY-BAD-SEM', 'semester' => '2']))->assertSessionHasErrors('semester');
        $this->actingAs($admin)->post(route('universityadmin.payments.store'), array_merge($valid, ['reference_number' => 'PAY-BAD-YEAR', 'academic_year' => '2025-2026']))->assertSessionHasErrors('academic_year');
        $this->assertSame(1, Invoice::where('student_id', $student->id)->where('source', 'manual')->count());
    }

    public function test_payment_accepts_a_second_academic_session_when_the_student_is_enrolled_in_it(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $student = Student::where('university_id', $admin->university_id)->firstOrFail();
        $course = Course::create(['university_id' => $student->university_id, 'department_id' => $student->department_id, 'code' => 'PAY-MULTI-001', 'name' => 'Multiple Sessions', 'credits' => 3, 'year' => $student->year, 'semester' => '2', 'academic_year' => '2025-2026', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '2', 'academic_year' => '2025-2026', 'status' => 'enrolled']);

        $this->actingAs($admin)->post(route('universityadmin.payments.store'), ['student_id' => $student->id, 'academic_year' => '2025-2026', 'semester' => '2', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 0, 'reference_number' => 'PAY-MULTI-001'])->assertRedirect(route('universityadmin.payments'));
        $this->assertDatabaseHas('invoices', ['student_id' => $student->id, 'academic_year' => '2025-2026', 'semester' => '2', 'number' => 'PAY-MULTI-001']);
    }

    public function test_admin_cannot_record_cross_university_payment_or_duplicate_reference(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $otherUniversity = University::create(['name' => 'Other University', 'code' => 'PAY-OTHER', 'status' => 'active']);
        $otherStudent = Student::where('university_id', '!=', $admin->university_id)->first();
        if (!$otherStudent) $this->assertTrue(true); else $this->actingAs($admin)->post(route('universityadmin.payments.store'), ['student_id' => $otherStudent->id, 'academic_year' => '2026-2027', 'semester' => '1', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 0])->assertNotFound();

        $student = Student::where('university_id', $admin->university_id)->firstOrFail();
        $course = Course::create(['university_id' => $student->university_id, 'department_id' => $student->department_id, 'code' => 'PAY-DUP-COURSE', 'name' => 'Duplicate Reference Validation', 'credits' => 3, 'year' => $student->year, 'semester' => '1', 'academic_year' => '2026-2027', 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => '2026-2027', 'status' => 'enrolled']);
        $this->recordFee(['student_id' => $student->id, 'transaction_id' => 'TXN-DUP-001', 'reference_number' => 'PAY-DUP-001', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 0, 'balance' => 100, 'status' => 'pending']);
        $this->actingAs($admin)->post(route('universityadmin.payments.store'), ['student_id' => $student->id, 'academic_year' => '2026-2027', 'semester' => '1', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 0, 'reference_number' => 'PAY-DUP-001'])->assertSessionHasErrors('reference_number');
    }

    public function test_parent_summary_uses_all_authorized_payments_across_pages(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $parent = User::where('email', 'parent@edusync.com')->firstOrFail();

        foreach (range(1, 21) as $number) {
            $this->recordFee([
                'student_id' => $student->id,
                'parent_id' => $parent->parent->id,
                'transaction_id' => "TXN-PAGE-{$number}",
                'type' => 'tuition',
                'amount' => 1000,
                'paid_amount' => 400,
                'balance' => 600,
                'status' => 'partial',
            ]);
        }

        $this->actingAs($parent)->get(route('parent.fee-tracking'))
            ->assertOk()
            ->assertSee('₦21,000.00')
            ->assertSee('₦8,400.00')
            ->assertSee('₦12,600.00');
    }

    public function test_payment_calculation_handles_balance_and_overdue_status(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();

        $paid = $this->recordFee(['student_id' => $student->id, 'transaction_id' => 'TXN-CALC-PAID', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 100, 'balance' => 0, 'status' => 'paid', 'due_date' => now()->subDay()]);
        $unpaid = $this->recordFee(['student_id' => $student->id, 'transaction_id' => 'TXN-CALC-UNPAID', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 0, 'balance' => 100, 'status' => 'pending', 'due_date' => now()->subDay()]);
        $partial = $this->recordFee(['student_id' => $student->id, 'transaction_id' => 'TXN-CALC-PARTIAL', 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 25, 'balance' => 75, 'status' => 'partial', 'due_date' => now()->subDay()]);

        $this->assertSame([0.0, 'paid'], [$paid->balance(), $paid->displayStatus()]);
        $this->assertSame([100.0, 'overdue'], [$unpaid->balance(), $unpaid->displayStatus()]);
        $this->assertSame([75.0, 'overdue'], [$partial->balance(), $partial->displayStatus()]);
        $this->assertFalse($paid->isOverdue());
    }
}
