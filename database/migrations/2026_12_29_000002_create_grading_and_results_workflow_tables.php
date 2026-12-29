<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('max_point', 4, 2)->default(5);
            $table->unsignedTinyInteger('ca_max')->default(40);
            $table->unsignedTinyInteger('exam_max')->default(60);
            $table->decimal('pass_point', 4, 2)->default(1);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('grade_bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_scale_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 4);
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->decimal('points', 4, 2);
            $table->string('remark', 40)->nullable();
            $table->timestamps();
        });

        Schema::table('results', function (Blueprint $table) {
            $table->decimal('ca_score', 5, 2)->nullable()->after('practical_score');
            $table->decimal('exam_score', 5, 2)->nullable()->after('ca_score');
            $table->string('approval_stage', 20)->default('draft')->after('status');
            $table->foreignId('grading_scale_id')->nullable()->after('grade_points')->constrained()->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->index(['course_id', 'semester', 'academic_year', 'approval_stage']);
        });

        Schema::create('result_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->json('old_values');
            $table->json('new_values');
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });

        Schema::create('course_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->constrained('courses')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'prerequisite_id']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('programme_id')->nullable()->after('department_id')->constrained('programmes')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('decision_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('approved_by');
            $t->dropColumn(['approved_at', 'decision_note']);
        });
        Schema::table('courses', function (Blueprint $t) {
            $t->dropConstrainedForeignId('programme_id');
            $t->dropColumn('archived_at');
        });
        Schema::dropIfExists('course_prerequisites');
        Schema::dropIfExists('result_corrections');
        Schema::table('results', function (Blueprint $t) {
            // MySQL may be using the composite index for the course_id foreign key.
            $t->index('course_id', 'results_course_id_plain_index');
        });
        Schema::table('results', function (Blueprint $t) {
            $t->dropIndex(['course_id', 'semester', 'academic_year', 'approval_stage']);
            $t->dropConstrainedForeignId('grading_scale_id');
            $t->dropConstrainedForeignId('approved_by');
            $t->dropConstrainedForeignId('published_by');
            $t->dropColumn(['ca_score', 'exam_score', 'approval_stage', 'submitted_at', 'approved_at', 'review_note']);
        });
        Schema::dropIfExists('grade_bands');
        Schema::dropIfExists('grading_scales');
    }
};
