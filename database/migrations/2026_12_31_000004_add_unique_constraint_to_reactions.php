<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One reaction of each type per person per post or reply. Existing duplicates (possible
 * before this constraint) are collapsed to the earliest row first.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('reactions')
            ->select('reactable_type', 'reactable_id', 'user_id', 'type', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as n'))
            ->groupBy('reactable_type', 'reactable_id', 'user_id', 'type')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        foreach ($duplicates as $d) {
            DB::table('reactions')->where(['reactable_type' => $d->reactable_type, 'reactable_id' => $d->reactable_id, 'user_id' => $d->user_id, 'type' => $d->type])
                ->where('id', '!=', $d->keep_id)->delete();
        }

        Schema::table('reactions', function (Blueprint $table) {
            $table->unique(['reactable_type', 'reactable_id', 'user_id', 'type'], 'reactions_one_per_user_type');
        });
    }

    public function down(): void
    {
        $needsPlainIndex = ! Schema::hasIndex('reactions', 'reactions_user_id_plain_index');
        Schema::table('reactions', function (Blueprint $table) use ($needsPlainIndex) {
            // MySQL needs an index on user_id for its foreign key once the unique index goes.
            if ($needsPlainIndex) {
                $table->index('user_id', 'reactions_user_id_plain_index');
            }
            $table->dropUnique('reactions_one_per_user_type');
        });
    }
};
