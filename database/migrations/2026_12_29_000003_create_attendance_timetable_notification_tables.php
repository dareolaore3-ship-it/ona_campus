<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->time('starts_at')->nullable();
            $table->string('topic')->nullable();
            $table->string('semester', 1);
            $table->string('academic_year', 9);
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'date', 'starts_at']);
        });

        Schema::table('attendance', function (Blueprint $table) {
            $table->foreignId('attendance_session_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendance')->cascadeOnDelete();
            $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
            $table->string('old_status', 20);
            $table->string('new_status', 20);
            $table->text('reason');
            $table->timestamps();
        });

        Schema::table('timetables', function (Blueprint $table) {
            $table->string('entry_type', 10)->default('class')->after('academic_year');
            $table->date('exam_date')->nullable()->after('day');
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('capacity')->nullable();
            $table->timestamps();
            $table->unique(['university_id', 'name']);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->string('dedupe_key', 120)->nullable()->after('category');
            $table->unique(['user_id', 'dedupe_key']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('university_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->index(['university_id', 'created_at']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
        Schema::table('activity_logs', function (Blueprint $t) {
            $t->dropForeign(['university_id']);
            $t->dropIndex(['university_id', 'created_at']);
            $t->dropColumn('university_id');
        });
        Schema::table('notifications', function (Blueprint $t) {
            // MySQL may be using the unique index for the user_id foreign key.
            $t->index('user_id', 'notifications_user_id_plain_index');
        });
        Schema::table('notifications', function (Blueprint $t) {
            $t->dropUnique(['user_id', 'dedupe_key']);
            $t->dropColumn('dedupe_key');
        });
        Schema::dropIfExists('venues');
        Schema::table('timetables', fn (Blueprint $t) => $t->dropColumn(['entry_type', 'exam_date']));
        Schema::dropIfExists('attendance_corrections');
        Schema::table('attendance', fn (Blueprint $t) => $t->dropConstrainedForeignId('attendance_session_id'));
        Schema::dropIfExists('attendance_sessions');
    }
};
