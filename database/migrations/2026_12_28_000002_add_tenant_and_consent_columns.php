<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Community discussions become institution-scoped (they were visible across all tenants).
        Schema::table('discussions', function (Blueprint $table) {
            $table->foreignId('university_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->index(['university_id', 'status']);
        });

        DB::table('discussions')->orderBy('id')->get(['id', 'user_id'])->each(function ($row) {
            $universityId = DB::table('users')->where('id', $row->user_id)->value('university_id');
            DB::table('discussions')->where('id', $row->id)->update(['university_id' => $universityId]);
        });

        // A student can withdraw consent for an approved parent link (NDPA 2023: consent must be revocable).
        Schema::table('parent_child_links', function (Blueprint $table) {
            $table->timestamp('revoked_at')->nullable()->after('rejected_at');
        });
    }

    public function down(): void
    {
        Schema::table('parent_child_links', function (Blueprint $table) {
            $table->dropColumn('revoked_at');
        });

        // Drop the foreign key first: on MySQL the composite index backs it.
        Schema::table('discussions', function (Blueprint $table) {
            $table->dropForeign(['university_id']);
        });
        Schema::table('discussions', function (Blueprint $table) {
            $table->dropIndex(['university_id', 'status']);
            $table->dropColumn('university_id');
        });
    }
};
