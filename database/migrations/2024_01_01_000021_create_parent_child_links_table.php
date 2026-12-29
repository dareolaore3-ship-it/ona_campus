<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_child_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('parents')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['parent_id', 'student_id']);
            $table->index(['student_id', 'status']);
        });

        DB::table('parent_student')->select('parent_id', 'student_id', 'created_at', 'updated_at')->orderBy('id')->each(function ($link) {
            DB::table('parent_child_links')->insertOrIgnore([
                'parent_id' => $link->parent_id, 'student_id' => $link->student_id, 'status' => 'approved',
                'requested_at' => $link->created_at, 'approved_at' => $link->created_at,
                'created_at' => $link->created_at, 'updated_at' => $link->updated_at,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_child_links');
    }
};
