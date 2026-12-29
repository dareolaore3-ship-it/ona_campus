<?php

use App\Services\Finance\LegacyPaymentImporter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One fee ledger: invoices are authoritative.
 *
 * - Archives the older "recorded payments" table (`payments`) as `legacy_payments`
 *   (kept, read-only in the application, never dropped).
 * - Maps every legacy row onto an invoice + verified invoice payment (see
 *   LegacyPaymentImporter), keeping the original id in `legacy_payment_id`.
 *
 * Safe to re-run: the import skips rows that are already mapped. Reversible: down()
 * deletes only what the import created and restores the original table name; it refuses
 * (rather than lose data) if new payments were recorded against imported invoices.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments') && ! Schema::hasTable('legacy_payments')) {
            Schema::rename('payments', 'legacy_payments');
        }

        if (! Schema::hasColumn('legacy_payments', 'migrated_invoice_id')) {
            Schema::table('legacy_payments', function (Blueprint $table) {
                $table->unsignedBigInteger('migrated_invoice_id')->nullable();
                $table->unsignedBigInteger('migrated_fee_payment_id')->nullable();
                $table->timestamp('archived_at')->nullable();
            });
        }

        if (! Schema::hasColumn('invoices', 'legacy_payment_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('fee_type', 40)->nullable();
                $table->string('source', 20)->default('billing');
                $table->unsignedBigInteger('legacy_payment_id')->nullable()->unique();
                $table->json('legacy_snapshot')->nullable();
            });
        }

        if (! Schema::hasColumn('fee_payments', 'legacy_payment_id')) {
            Schema::table('fee_payments', function (Blueprint $table) {
                $table->unsignedBigInteger('legacy_payment_id')->nullable()->unique();
            });
        }

        app(LegacyPaymentImporter::class)->importAll();

        \Illuminate\Support\Facades\DB::table('legacy_payments')->whereNull('archived_at')->update(['archived_at' => now()]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'legacy_payment_id')) {
            app(LegacyPaymentImporter::class)->revertAll();
        }

        if (Schema::hasColumn('fee_payments', 'legacy_payment_id')) {
            Schema::table('fee_payments', function (Blueprint $table) {
                $table->dropUnique(['legacy_payment_id']);
                $table->dropColumn('legacy_payment_id');
            });
        }

        if (Schema::hasColumn('invoices', 'legacy_payment_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropUnique(['legacy_payment_id']);
            });
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn(['fee_type', 'source', 'legacy_payment_id', 'legacy_snapshot']);
            });
        }

        if (Schema::hasTable('legacy_payments')) {
            if (Schema::hasColumn('legacy_payments', 'migrated_invoice_id')) {
                Schema::table('legacy_payments', function (Blueprint $table) {
                    $table->dropColumn(['migrated_invoice_id', 'migrated_fee_payment_id', 'archived_at']);
                });
            }
            if (! Schema::hasTable('payments')) {
                Schema::rename('legacy_payments', 'payments');
            }
        }
    }
};
