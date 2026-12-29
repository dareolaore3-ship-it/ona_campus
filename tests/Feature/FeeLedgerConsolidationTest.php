<?php

namespace Tests\Feature;

use App\Models\FeePayment;
use App\Models\Invoice;
use App\Models\LegacyPayment;
use App\Models\Role;
use App\Services\Finance\FeeLedger;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/**
 * The fee-ledger consolidation migration runs DDL (rename table, add columns), which MySQL
 * commits implicitly, so this class builds its own fresh schema instead of RefreshDatabase
 * and marks the shared schema dirty afterwards so the next class migrates again.
 */
class FeeLedgerConsolidationTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions;

    private object $migration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
        $this->migration = require database_path('migrations/2026_12_31_000001_consolidate_fee_ledgers.php');
        // Back to the pre-upgrade schema: the old `payments` ledger.
        $this->migration->down();
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    /** Seed the OLD ledger exactly as the previous release wrote it. */
    private function seedLegacy(): array
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->linkParent($a['parent'], $a['student']);
        $verifier = $this->makeUser(Role::BURSAR, $a['institution']);
        $rows = [
            // id, student, type, amount, paid, status, ref, method, paid_date, due_date
            [101, $a['student'], 'tuition', 100000, 100000, 'paid', 'LEG-REF-1', 'Bank transfer', '2026-09-01', '2026-09-30', ['verified_by' => $verifier->id]],
            [102, $a['student'], 'hostel', 45000, 20000, 'partial', 'LEG-REF-2', 'Bank teller', '2026-09-05', '2099-01-01', null],
            [103, $a['student'], 'library', 350, 0, 'overdue', null, null, null, '2026-01-01', null],
            [104, $b['student'], 'tuition', 70000, 30000, 'partial', 'LEG-REF-B', 'POS', '2026-09-03', '2099-01-01', null],
        ];
        foreach ($rows as [$id, $student, $type, $amount, $paid, $status, $ref, $method, $paidDate, $due, $meta]) {
            DB::table('payments')->insert([
                'id' => $id, 'student_id' => $student->id, 'parent_id' => $student->is($a['student']) ? $a['parent']->id : null,
                'transaction_id' => "TXN-{$id}", 'type' => $type, 'amount' => $amount, 'paid_amount' => $paid, 'balance' => $amount - $paid,
                'status' => $status, 'semester' => '1', 'academic_year' => '2026-2027', 'due_date' => $due, 'paid_date' => $paidDate,
                'payment_method' => $method, 'reference_number' => $ref, 'description' => "Legacy {$type}", 'metadata' => $meta ? json_encode($meta) : null,
                'created_at' => '2026-08-01 10:00:00', 'updated_at' => '2026-08-02 10:00:00',
            ]);
        }

        return [$a, $b, $verifier];
    }

    public function test_migration_preserves_every_legacy_row_count_sums_and_details(): void
    {
        [$a, $b, $verifier] = $this->seedLegacy();
        $legacyCount = DB::table('payments')->count();
        $legacyBilled = (float) DB::table('payments')->sum('amount');
        $legacyPaid = (float) DB::table('payments')->sum('paid_amount');

        $this->migration->up();

        $this->assertFalse(Schema::hasTable('payments'));
        $this->assertTrue(Schema::hasTable('legacy_payments'), 'The old ledger is archived, not dropped.');
        $this->assertSame($legacyCount, DB::table('legacy_payments')->count());
        $this->assertSame(0, DB::table('legacy_payments')->whereNull('archived_at')->count());

        $invoices = Invoice::withoutGlobalScopes()->where('source', 'legacy')->get();
        $this->assertSame($legacyCount, $invoices->count());
        $this->assertSame($legacyBilled, (float) $invoices->sum('total'));
        $this->assertSame($legacyPaid, (float) $invoices->sum('amount_paid'));
        $this->assertEqualsCanonicalizing([101, 102, 103, 104], $invoices->pluck('legacy_payment_id')->all());

        $paid = FeePayment::withoutGlobalScopes()->where('legacy_payment_id', 101)->firstOrFail();
        $this->assertSame('verified', $paid->status);
        $this->assertSame('LEG-REF-1', $paid->reference);
        $this->assertSame('2026-09-01', $paid->paid_on->toDateString());
        $this->assertSame($verifier->id, $paid->verified_by);
        $this->assertSame('bank_transfer', $paid->method);
        $this->assertSame((int) $a['institution']->id, (int) $paid->university_id);
        $this->assertSame('bank_deposit', FeePayment::withoutGlobalScopes()->where('legacy_payment_id', 102)->value('method'));
        $this->assertFalse(FeePayment::withoutGlobalScopes()->where('legacy_payment_id', 103)->exists(), 'Nothing was paid, so no payment is invented.');

        $unpaid = $invoices->firstWhere('legacy_payment_id', 103);
        $this->assertSame('overdue', $unpaid->displayStatus());
        $this->assertSame('overdue', $unpaid->legacy_snapshot['status']);
        $this->assertSame('TXN-103', $unpaid->referenceLabel());
        $this->assertSame('2026-08-01 10:00:00', $unpaid->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('partial', $invoices->firstWhere('legacy_payment_id', 102)->displayStatus());
        $this->assertSame((int) $b['institution']->id, (int) $invoices->firstWhere('legacy_payment_id', 104)->university_id);
        $this->assertSame($invoices->firstWhere('legacy_payment_id', 101)->id, (int) DB::table('legacy_payments')->where('id', 101)->value('migrated_invoice_id'));
    }

    public function test_rerunning_the_import_is_a_no_op_and_existing_invoice_payments_are_attached_not_duplicated(): void
    {
        [$a] = $this->seedLegacy();
        // The same teller payment was ALSO entered on the invoice ledger before the upgrade.
        $invoice = Invoice::withoutGlobalScopes()->create(['university_id' => $a['institution']->id, 'student_id' => $a['student']->id, 'number' => 'INV-PRE-1', 'academic_year' => '2026-2027', 'semester' => '1', 'total' => 45000, 'status' => 'unpaid']);
        DB::table('invoice_items')->insert(['invoice_id' => $invoice->id, 'description' => 'Hostel', 'kind' => 'charge', 'amount' => 45000, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('fee_payments')->insert(['university_id' => $a['institution']->id, 'invoice_id' => $invoice->id, 'amount' => 20000, 'method' => 'bank_deposit', 'reference' => 'LEG-REF-2', 'paid_on' => '2026-09-05', 'status' => 'verified', 'created_at' => now(), 'updated_at' => now()]);

        $this->migration->up();
        $snapshot = [Invoice::withoutGlobalScopes()->count(), FeePayment::withoutGlobalScopes()->count(), (float) Invoice::withoutGlobalScopes()->sum('total')];

        $this->assertSame(102, (int) FeePayment::withoutGlobalScopes()->where('reference', 'LEG-REF-2')->value('legacy_payment_id'));
        $this->assertSame(1, FeePayment::withoutGlobalScopes()->where('reference', 'like', 'LEG-REF-2%')->count(), 'The attached payment is not duplicated.');
        $this->assertSame(3, Invoice::withoutGlobalScopes()->where('source', 'legacy')->count());

        $this->migration->up(); // re-run
        $this->assertSame($snapshot, [Invoice::withoutGlobalScopes()->count(), FeePayment::withoutGlobalScopes()->count(), (float) Invoice::withoutGlobalScopes()->sum('total')]);
    }

    public function test_rollback_restores_the_old_ledger_and_removes_only_imported_records(): void
    {
        $this->seedLegacy();
        $before = DB::table('payments')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
        $this->migration->up();
        $this->migration->down();

        $this->assertTrue(Schema::hasTable('payments'));
        $this->assertFalse(Schema::hasTable('legacy_payments'));
        $this->assertFalse(Schema::hasColumn('invoices', 'legacy_payment_id'));
        $this->assertSame(0, Invoice::withoutGlobalScopes()->count());
        $this->assertSame(0, FeePayment::withoutGlobalScopes()->count());
        $this->assertSame($before, DB::table('payments')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all());

        $this->migration->up(); // and forward again
        $this->assertSame(4, Invoice::withoutGlobalScopes()->where('source', 'legacy')->count());
    }

    public function test_rollback_refuses_when_new_payments_were_recorded_on_imported_invoices(): void
    {
        [$a] = $this->seedLegacy();
        $this->migration->up();
        $invoice = Invoice::withoutGlobalScopes()->where('legacy_payment_id', 102)->firstOrFail();
        FeePayment::withoutGlobalScopes()->create(['university_id' => $a['institution']->id, 'invoice_id' => $invoice->id, 'amount' => 1000, 'method' => 'cash', 'reference' => 'NEW-1', 'paid_on' => now()->toDateString(), 'status' => 'verified']);

        $this->expectException(\RuntimeException::class);
        $this->migration->down();
    }

    public function test_totals_agree_across_student_parent_bursar_admin_and_finance_views_and_stay_in_their_institution(): void
    {
        [$a, $b] = $this->seedLegacy();
        $this->migration->up();
        $bursar = $this->makeUser(Role::BURSAR, $a['institution']);

        $summary = app(FeeLedger::class)->summarize(Invoice::withoutGlobalScopes()->where('student_id', $a['student']->id)->get());
        $this->assertSame([145350.0, 120000.0, 25350.0], [$summary['total_due'], $summary['total_paid'], $summary['total_balance']]);

        $this->actingAs($a['student']->user)->get(route('student.payments'))->assertOk()
            ->assertSee('₦145,350.00')->assertSee('₦120,000.00')->assertSee('₦25,350.00')->assertSee('LEG-REF-1')->assertDontSee('LEG-REF-B');
        $this->actingAs($a['parent']->user)->get(route('parent.fee-tracking'))->assertOk()
            ->assertSee('₦145,350.00')->assertSee('₦120,000.00')->assertSee('₦25,350.00')->assertDontSee('LEG-REF-B');
        $this->actingAs($a['admin'])->get(route('universityadmin.payments'))->assertOk()
            ->assertSee('₦145,350')->assertSee('₦120,000')->assertSee('LEG-REF-2')->assertDontSee('LEG-REF-B')->assertDontSee($b['student']->student_id);
        $this->actingAs($bursar)->get(route('finance.index', ['academic_year' => '2026-2027']))->assertOk()
            ->assertSee('145,350.00')->assertSee('120,000.00')->assertDontSee('LEG-000104');
        $this->assertSame(25350.0, $a['parent']->fresh()->getTotalPaymentsDue());
        $this->assertSame(25350.0, $a['student']->fresh()->getPaymentSummary()['balance']);

        // The other institution sees only its own imported fee.
        $this->actingAs($b['admin'])->get(route('universityadmin.payments'))->assertOk()->assertSee('LEG-REF-B')->assertDontSee('LEG-REF-1');
        $foreign = Invoice::withoutGlobalScopes()->where('legacy_payment_id', 101)->firstOrFail();
        $this->actingAs($b['admin'])->get(route('finance.invoices.show', $foreign))->assertNotFound();
    }

    public function test_the_archived_ledger_is_read_only(): void
    {
        $this->seedLegacy();
        $this->migration->up();
        $legacy = LegacyPayment::findOrFail(101);
        $this->assertSame('100000.00', (string) $legacy->amount);

        $this->expectException(\LogicException::class);
        $legacy->update(['amount' => 1]);
    }
}
