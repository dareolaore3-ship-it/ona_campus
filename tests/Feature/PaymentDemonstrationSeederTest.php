<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentDemonstrationSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): void
    {
        putenv('DEMO_SEED_PASSWORD=' . Str::random(32));
        $this->seed(\Database\Seeders\TargetedDemoSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationPaymentSeeder::class);
    }

    public function test_demo_payments_are_idempotent_valid_and_visible_to_authorized_users(): void
    {
        $this->seedDemo();
        $this->seed(\Database\Seeders\DemonstrationPaymentSeeder::class);

        $admin = User::where('email', 'demo.universityadmin@edusyn.com')->firstOrFail();
        $student = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $parent = User::where('email', 'demo.parent@edusyn.com')->firstOrFail();
        $this->assertSame(2, $parent->parent->students()->count());
        $this->assertFalse($parent->parent->students()->where('students.student_id', 'STU-2024-003')->exists());
        $payments = Invoice::withoutGlobalScope('institution')->with('student')->where('number', 'like', 'DEMO-PAY-%')->get();

        $this->assertCount(4, $payments);
        $this->assertSame(4, $payments->unique('number')->count());
        foreach ($payments as $payment) {
            $this->assertGreaterThanOrEqual(350, (float) $payment->total);
            $this->assertLessThanOrEqual((float) $payment->total, (float) $payment->amount_paid);
            $this->assertSame((float) $payment->total - (float) $payment->amount_paid, $payment->balance());
            $this->assertTrue($payment->student->enrollments()->where('status', 'enrolled')->where('semester', $payment->semester)->where('academic_year', $payment->academic_year)->exists());
        }

        $this->assertSame('paid', $payments->firstWhere('number', 'DEMO-PAY-001')->displayStatus());
        $this->assertSame('partial', $payments->firstWhere('number', 'DEMO-PAY-002')->displayStatus());
        $this->assertSame('overdue', $payments->firstWhere('number', 'DEMO-PAY-003')->displayStatus());
        $this->assertSame('partial', $payments->firstWhere('number', 'DEMO-PAY-004')->displayStatus());

        $this->actingAs($admin)->get(route('universityadmin.payments'))->assertOk()->assertSee('DEMO-PAY-001')->assertSee('DEMO-PAY-003');
        $this->actingAs($student->user)->get(route('student.payments'))->assertOk()->assertSee('DEMO-PAY-001')->assertSee('DEMO-PAY-004')->assertDontSee('DEMO-PAY-002');
        $this->actingAs($parent)->get(route('parent.fee-tracking'))->assertOk()->assertSee('DEMO-PAY-001')->assertSee('DEMO-PAY-002')->assertDontSee('DEMO-PAY-003');
    }
}
