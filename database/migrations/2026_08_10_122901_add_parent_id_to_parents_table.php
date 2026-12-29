<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('parents', 'parent_id')) {
            Schema::table('parents', function (Blueprint $table) {
                $table->string('parent_id', 30)->nullable()->unique()->after('user_id');
            });
        }

        $nextNumber = 1;
        DB::table('parents')->whereNull('parent_id')->orderBy('id')->each(function ($parent) use (&$nextNumber) {
            do {
                $identifier = sprintf('PAR-2024-%03d', $nextNumber++);
            } while (DB::table('parents')->where('parent_id', $identifier)->exists());

            DB::table('parents')->where('id', $parent->id)->update(['parent_id' => $identifier]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('parents', 'parent_id')) {
            Schema::table('parents', fn (Blueprint $table) => $table->dropUnique(['parent_id'])->dropColumn('parent_id'));
        }
    }
};
