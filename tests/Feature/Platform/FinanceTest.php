<?php

namespace Tests\Feature\Platform;

use App\Models\FeeCategory;
use App\Models\FeePayment;
use App\Models\Invoice;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function invoiced(): array
    {
        $a = $this->makeInstitution('AAA');
        $bursar = $this->makeUser(Role::BURSAR, $a['institution']);
        $this->actingAs($bursar)->post(route('finance.categories.store'), ['name' => 'Tuition'])->assertSessionHas('success');
        $category = FeeCategory::withoutGlobalScopes()->firstOrFail();
        $this->post(route('finance.structures.store'), ['fee_category_id' => $category->id, 'academic_year' => $this->year(), 'amount' => 100000, 'level' => '1'])->assertSessionHas('success');
        $this->post(route('finance.structures.store'), ['fee_category_id' => $category->id, 'academic_year' => $this->year(), 'amount' => 999, 'level' => '4'])->assertSessionHas('success');
        $this->post(route('finance.invoices.generate'), ['academic_year' => $this->year()])->assertSessionHas('success');
        $this->post(route('finance.invoices.generate'), ['academic_year' => $this->year()]); // idempotent

        return $a + ['bursar' => $bursar, 'invoice' => Invoice::withoutGlobalScopes()->firstOrFail()];
    }

    public function test_invoices_are_generated_once_from_matching_structures(): void
    {
        $a = $this->invoiced();
        $this->assertSame(1, Invoice::withoutGlobalScopes()->count());
        $this->assertSame('100000.00', (string) $a['invoice']->total, 'Only the level-1 structure applies to a level-1 student.');
        $this->assertSame('unpaid', $a['invoice']->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'category' => 'fees']);
    }

    public function test_a_submitted_payment_changes_nothing_until_verified(): void
    {
        Storage::fake('local');
        $a = $this->invoiced();
        $this->actingAs($a['student']->user)->get(route('student.fees'))->assertOk()->assertSee($a['invoice']->number);
        $this->post(route('student.fees.pay', $a['invoice']), ['amount' => 40000, 'method' => 'bank_transfer', 'reference' => 'TRF-0001', 'paid_on' => now()->toDateString(), 'evidence' => UploadedFile::fake()->create('teller.pdf', 100, 'application/pdf')])->assertSessionHas('success');
        $payment = FeePayment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('0.00', (string) $a['invoice']->fresh()->amount_paid);
        Storage::disk('local')->assertExists($payment->evidence_path);

        // Duplicate references and over-payment (counting pending) are refused.
        $this->post(route('student.fees.pay', $a['invoice']), ['amount' => 100, 'method' => 'bank_transfer', 'reference' => 'TRF-0001', 'paid_on' => now()->toDateString()])->assertSessionHasErrors('reference');
        $this->post(route('student.fees.pay', $a['invoice']), ['amount' => 60001, 'method' => 'bank_transfer', 'reference' => 'TRF-0002', 'paid_on' => now()->toDateString()])->assertSessionHasErrors('amount');
        // A student cannot verify.
        $this->post(route('finance.payments.verify', $payment), ['decision' => 'verify'])->assertForbidden();

        $this->actingAs($a['bursar'])->get(route('finance.index'))->assertOk()->assertSee('TRF-0001');
        $this->get(route('finance.payments.evidence', $payment))->assertOk();
        $this->post(route('finance.payments.verify', $payment), ['decision' => 'verify'])->assertSessionHas('success');
        $invoice = $a['invoice']->fresh();
        $this->assertSame('40000.00', (string) $invoice->amount_paid);
        $this->assertSame('partial', $invoice->status);
        $this->assertNotNull($payment->fresh()->receipt_number);
        $this->post(route('finance.payments.verify', $payment), ['decision' => 'reject', 'note' => 'x'])->assertSessionHasErrors('payment');

        $this->actingAs($a['student']->user)->get(route('student.fees.receipt', $payment))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_rejected_payments_explain_why_and_scholarships_reduce_the_balance(): void
    {
        $a = $this->invoiced();
        $this->actingAs($a['student']->user)->post(route('student.fees.pay', $a['invoice']), ['amount' => 1000, 'method' => 'pos', 'reference' => 'POS-77', 'paid_on' => now()->toDateString()]);
        $payment = FeePayment::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($a['bursar'])->post(route('finance.payments.verify', $payment), ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->post(route('finance.payments.verify', $payment), ['decision' => 'reject', 'note' => 'Not on statement'])->assertSessionHas('success');
        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'title' => 'Payment could not be verified']);

        $this->post(route('finance.invoices.adjust', $a['invoice']), ['kind' => 'scholarship', 'description' => 'Merit scholarship', 'amount' => 100000])->assertSessionHas('success');
        $this->assertSame('paid', $a['invoice']->fresh()->status);
    }

    public function test_parents_see_only_linked_childrens_fees_and_other_institutions_are_isolated(): void
    {
        $a = $this->invoiced();
        $b = $this->makeInstitution('BBB');
        $this->actingAs($a['parent']->user)->get(route('parent.fees'))->assertOk()->assertDontSee($a['invoice']->number);
        $this->post(route('parent.fees.pay', $a['invoice']), ['amount' => 10, 'method' => 'cash', 'reference' => 'C-1', 'paid_on' => now()->toDateString()])->assertNotFound();

        $this->linkParent($a['parent'], $a['student']);
        $this->get(route('parent.fees'))->assertOk()->assertSee($a['invoice']->number);
        $this->post(route('parent.fees.pay', $a['invoice']), ['amount' => 10, 'method' => 'cash', 'reference' => 'C-1', 'paid_on' => now()->toDateString()])->assertSessionHas('success');

        $this->actingAs($b['admin'])->get(route('finance.invoices.show', $a['invoice']))->assertNotFound();
        $payment = FeePayment::withoutGlobalScopes()->firstOrFail();
        $this->post(route('finance.payments.verify', $payment), ['decision' => 'verify'])->assertNotFound();
        $this->assertSame('pending', $payment->fresh()->status);

        $otherStudent = $b['student'];
        $this->actingAs($otherStudent->user)->get(route('student.fees.receipt', $payment))->assertNotFound();
    }

    public function test_invoices_with_verified_payments_cannot_be_cancelled(): void
    {
        $a = $this->invoiced();
        $this->actingAs($a['bursar'])->post(route('finance.invoices.payments', $a['invoice']), ['amount' => 5000, 'method' => 'cash', 'reference' => 'CASH-1', 'paid_on' => now()->toDateString()])->assertSessionHas('success');
        $payment = FeePayment::withoutGlobalScopes()->firstOrFail();
        // The bursar who recorded it cannot also verify it.
        $this->post(route('finance.payments.verify', $payment), ['decision' => 'verify'])->assertSessionHasErrors('payment');
        $this->actingAs($a['admin'])->post(route('finance.payments.verify', $payment), ['decision' => 'verify'])->assertSessionHas('success');
        $this->post(route('finance.invoices.cancel', $a['invoice']), ['reason' => 'Duplicate'])->assertSessionHasErrors('invoice');
        $this->get(route('finance.report', ['academic_year' => $this->year()]))->assertOk();
    }
}
