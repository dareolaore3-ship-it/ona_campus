<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Officer roles: a faculty officer belongs to a faculty (HODs and department officers
 * already carry users.department_id), and departmental/faculty sign-off is recorded on
 * course registrations and results. Purely additive; existing rows are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('faculty_id')->nullable()->constrained('faculties')->nullOnDelete();
        });
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('hod_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hod_approved_at')->nullable();
        });
        Schema::table('results', function (Blueprint $table) {
            $table->foreignId('hod_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hod_approved_at')->nullable();
            $table->foreignId('faculty_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('faculty_approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hod_approved_by');
            $table->dropConstrainedForeignId('faculty_approved_by');
            $table->dropColumn(['hod_approved_at', 'faculty_approved_at']);
        });
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hod_approved_by');
            $table->dropColumn('hod_approved_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('faculty_id');
        });
    }
};
