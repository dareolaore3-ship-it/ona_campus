<?php

namespace Tests\Feature\Acceptance;

use App\Models\FeeCategory;
use App\Models\FeePayment;
use App\Models\Invoice;
use App\Models\ParentChildLink;
use App\Models\Role;
use App\Models\Scholarship;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AssertsDenied;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** (e) Parent verification with several children; (f) invoice -> scholarship -> payment -> receipt and balance. */
class ParentAndFinanceAcceptanceTest extends TestCase
{
    use AssertsDenied, BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function secondChild(array $a): Student
    {
        $user = $this->makeUser(Role::STUDENT, $a['institution'], ['name' => 'Second Child Demo']);

        return Student::create(['user_id' => $user->id, 'university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'student_id' => 'STU-AAA-777', 'year' => '2', 'semester' => '1']);
    }

    public function test_parent_requests_two_children_and_sees_each_only_after_consent_and_verification(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['student']->user->update(['name' => 'First Child Demo']);
        $second = $this->secondChild($a);
        $this->publishedResult($a['student'], $a['course'], 5, 'A');

        $this->actingAs($a['parent']->user)->post(route('parent.connect-child.store'), ['student_id' => $a['student']->student_id, 'relationship' => 'guardian'])->assertSessionHasNoErrors();
        $this->post(route('parent.connect-child.store'), ['student_id' => $second->student_id])->assertSessionHasNoErrors();
        $this->assertSame(2, ParentChildLink::where('parent_id', $a['parent']->id)->where('status', 'pending')->count());
        // Pending: nothing shared.
        $this->get(route('parent.dashboard'))->assertOk()->assertDontSee('First Child Demo');
        $this->get(route('parent.children.performance', $a['student']))->assertForbidden();

        // Each student consents.
        foreach ([$a['student'], $second] as $child) {
            $link = ParentChildLink::where('student_id', $child->id)->firstOrFail();
            $this->actingAs($child->user)->post(route('student.parent-requests.approve', $link))->assertSessionHas('success');
        }
        // Consent alone is not enough.
        $this->actingAs($a['parent']->user)->get(route('parent.children.performance', $a['student']))->assertForbidden();

        // Institution verifies the first relationship only.
        $first = ParentChildLink::where('student_id', $a['student']->id)->firstOrFail();
        $this->actingAs($a['admin'])->get(route('universityadmin.parent-connections'))->assertOk()->assertSee($a['student']->student_id);
        $this->post(route('universityadmin.parent-links.verify', $first))->assertSessionHas('success');
        $this->assertDatabaseHas('activity_logs', ['action' => 'parent_link_verified']);

        $this->actingAs($a['parent']->user)->get(route('parent.dashboard'))->assertOk()->assertSee('First Child Demo')->assertDontSee('Second Child Demo');
        $this->get(route('parent.children.performance', $a['student']))->assertOk()->assertSee($a['course']->name);
        $this->get(route('parent.children.performance', $second))->assertForbidden();
        $this->assertDenied($this->get(route('parent.children.timetable', $second)));

        // Second verified: both children available.
        $this->actingAs($a['admin'])->post(route('universityadmin.parent-links.verify', ParentChildLink::where('student_id', $second->id)->firstOrFail()))->assertSessionHas('success');
        $this->actingAs($a['parent']->user)->get(route('parent.dashboard'))->assertOk()->assertSee('First Child Demo')->assertSee('Second Child Demo');
        $this->get(route('parent.children.timetable', $second))->assertOk();
        $this->assertSame(2, $a['parent']->fresh()->students()->count());

        // A student can withdraw consent; access ends immediately.
        $this->actingAs($second->user)->post(route('student.parent-requests.revoke', ParentChildLink::where('student_id', $second->id)->firstOrFail()))->assertRedirect();
        $this->actingAs($a['parent']->user)->get(route('parent.children.performance', $second))->assertForbidden();
        $this->get(route('parent.children.performance', $a['student']))->assertOk();
    }

    public function test_admin_verification_policy_and_cross_institution_requests(): void
    {
        $a = $this->makeInstitution('AAA', ['parent_access_policy' => 'admin_verification']);
        $b = $this->makeInstitution('BBB');
        // A parent at B cannot reach a student at A, and gets the same answer as for an unknown ID.
        $this->actingAs($b['parent']->user)->post(route('parent.connect-child.store'), ['student_id' => $a['student']->student_id])->assertSessionHasErrors('student_id');
        $this->post(route('parent.connect-child.store'), ['student_id' => 'NO-SUCH-ID'])->assertSessionHasErrors('student_id');

        $this->actingAs($a['parent']->user)->post(route('parent.connect-child.store'), ['student_id' => $a['student']->student_id])->assertSessionHasNoErrors();
        $link = ParentChildLink::firstOrFail();
        // Admin of another institution cannot verify it.
        $this->actingAs($b['admin'])->post(route('universityadmin.parent-links.verify', $link))->assertNotFound();
        $this->assertNull($link->fresh()->verified_at);
        // Under this policy, the institution's verification activates the link.
        $this->actingAs($a['admin'])->post(route('universityadmin.parent-links.verify', $link))->assertSessionHas('success');
        $this->assertTrue($link->fresh()->isActive());
        $this->actingAs($a['parent']->user)->get(route('parent.children.performance', $a['student']))->assertOk();
        // Rejection needs a reason.
        $this->actingAs($a['admin'])->post(route('universityadmin.parent-links.reject', $link), [])->assertSessionHasErrors('reason');
    }

    public function test_invoice_scholarship_payment_receipt_and_balance(): void
    {
        $a = $this->makeInstitution('AAA');
        $bursar = $this->makeUser(Role::BURSAR, $a['institution']);
        $this->linkParent($a['parent'], $a['student']);

        $this->actingAs($bursar)->post(route('finance.categories.store'), ['name' => 'Tuition'])->assertSessionHas('success');
        $this->post(route('finance.categories.store'), ['name' => 'Accommodation'])->assertSessionHas('success');
        [$tuition, $hostel] = FeeCategory::orderBy('id')->get()->all();
        $this->post(route('finance.structures.store'), ['fee_category_id' => $tuition->id, 'academic_year' => $this->year(), 'amount' => 150000, 'level' => '1'])->assertSessionHas('success');
        $this->post(route('finance.structures.store'), ['fee_category_id' => $hostel->id, 'academic_year' => $this->year(), 'amount' => 50000])->assertSessionHas('success');
        $this->post(route('finance.invoices.generate'), ['academic_year' => $this->year()])->assertSessionHas('success');
        $invoice = Invoice::firstOrFail();
        $this->assertSame('200000.00', (string) $invoice->total);
        $this->assertEquals(200000, $invoice->balance());

        // 25% scholarship on charges = 50,000.
        $this->post(route('finance.scholarships.store'), ['name' => 'Merit award', 'kind' => 'scholarship', 'value_type' => 'percent', 'value' => 25])->assertSessionHas('success');
        $merit = Scholarship::firstOrFail();
        $this->post(route('finance.scholarships.award'), ['scholarship_id' => $merit->id, 'invoice_number' => $invoice->number])->assertSessionHas('success');
        $this->assertEquals(150000, $invoice->fresh()->balance());
        // Cannot be applied twice to one invoice.
        $this->post(route('finance.scholarships.award'), ['scholarship_id' => $merit->id, 'invoice_number' => $invoice->number])->assertSessionHasErrors('invoice_number');

        // Parent submits a transfer; it changes nothing until the bursar verifies it.
        $this->actingAs($a['parent']->user)->post(route('parent.fees.pay', $invoice), ['amount' => 100000, 'method' => 'bank_transfer', 'reference' => 'TRF-ACC-1', 'paid_on' => now()->toDateString()])->assertSessionHas('success');
        $payment = FeePayment::firstOrFail();
        $this->assertEquals(150000, $invoice->fresh()->balance());
        $this->actingAs($bursar)->post(route('finance.payments.verify', $payment), ['decision' => 'verify'])->assertSessionHas('success');
        $invoice->refresh();
        $this->assertEquals(50000, $invoice->balance());
        $this->assertSame('partial', $invoice->status);
        $this->assertNotNull($payment->fresh()->receipt_number);

        // A fixed bursary larger than the balance is capped at the balance.
        $this->post(route('finance.scholarships.store'), ['name' => 'Hardship bursary', 'kind' => 'discount', 'value_type' => 'fixed', 'value' => 80000])->assertSessionHas('success');
        $bursary = Scholarship::where('name', 'Hardship bursary')->firstOrFail();
        $this->post(route('finance.scholarships.award'), ['scholarship_id' => $bursary->id, 'invoice_number' => $invoice->number])->assertSessionHas('success');
        $this->assertDatabaseHas('scholarship_awards', ['scholarship_id' => $bursary->id, 'amount' => 50000]);
        $invoice->refresh();
        $this->assertEquals(0, $invoice->balance());
        $this->assertSame('paid', $invoice->status);

        // Receipt and balance as the student and the parent see them.
        $this->actingAs($a['student']->user)->get(route('student.fees'))->assertOk()->assertSee($invoice->number)->assertSee($payment->fresh()->receipt_number);
        $this->get(route('student.fees.receipt', $payment))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($a['parent']->user)->get(route('parent.fees.receipt', $payment))->assertOk();
        $this->actingAs($bursar)->get(route('finance.report', ['academic_year' => $this->year()]))->assertOk();
    }

    public function test_finance_and_scholarships_are_isolated_between_institutions(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $bursarA = $this->makeUser(Role::BURSAR, $a['institution']);
        $this->actingAs($bursarA)->post(route('finance.categories.store'), ['name' => 'Tuition']);
        $this->post(route('finance.structures.store'), ['fee_category_id' => FeeCategory::firstOrFail()->id, 'academic_year' => $this->year(), 'amount' => 1000]);
        $this->post(route('finance.invoices.generate'), ['academic_year' => $this->year()]);
        $this->post(route('finance.scholarships.store'), ['name' => 'A only', 'kind' => 'scholarship', 'value_type' => 'percent', 'value' => 10]);
        $invoice = Invoice::firstOrFail();
        $scholarship = Scholarship::firstOrFail();

        $bursarB = $this->makeUser(Role::BURSAR, $b['institution']);
        $this->actingAs($bursarB)->get(route('finance.scholarships'))->assertOk()->assertDontSee('A only');
        $this->post(route('finance.scholarships.award'), ['scholarship_id' => $scholarship->id, 'invoice_number' => $invoice->number])->assertSessionHasErrors('scholarship_id');
        $this->assertDenied($this->post(route('finance.scholarships.toggle', $scholarship)));
        $this->assertDenied($this->get(route('finance.invoices.show', $invoice)));
        // B's own scholarship cannot be applied to A's invoice number either.
        $this->post(route('finance.scholarships.store'), ['name' => 'B only', 'kind' => 'scholarship', 'value_type' => 'percent', 'value' => 10]);
        $bScholarship = Scholarship::withoutGlobalScopes()->where('name', 'B only')->firstOrFail();
        $this->post(route('finance.scholarships.award'), ['scholarship_id' => $bScholarship->id, 'invoice_number' => $invoice->number])->assertSessionHasErrors('invoice_number');
        $this->assertDatabaseCount('scholarship_awards', 0);
        $this->assertTrue((bool) $scholarship->fresh()->is_active);
        $this->assertDenied($this->actingAs($b['student']->user)->post(route('student.fees.pay', $invoice), ['amount' => 10, 'method' => 'cash', 'reference' => 'X-1', 'paid_on' => now()->toDateString()]));
    }
}
