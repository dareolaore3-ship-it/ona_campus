<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Academic structure shared by every type of institution:
| faculties/schools -> departments -> programmes, and sessions -> terms.
| A "term" is a semester for tertiary institutions and a term for schools.
| Terms carry a `sequence` (1..3) that maps onto the existing `semester`
| columns, and sessions carry a `code` (e.g. 2026-2027) that maps onto the
| existing `academic_year` columns, so earlier records keep working.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->json('settings')->nullable()->after('public_profile_enabled');
        });

        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 20)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['university_id', 'name']);
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('faculty_id')->nullable()->after('university_id')->constrained('faculties')->nullOnDelete();
        });

        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('code', 20)->nullable();
            $table->string('award', 60)->nullable();
            $table->unsignedTinyInteger('duration_years')->default(4);
            $table->text('description')->nullable();
            $table->boolean('admissions_open')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['university_id', 'code']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('programme_id')->nullable()->after('department_id')->constrained('programmes')->nullOnDelete();
        });

        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('code', 9);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->unique(['university_id', 'code']);
        });

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedTinyInteger('sequence');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('registration_open')->default(false);
            $table->timestamps();
            $table->unique(['academic_session_id', 'sequence']);
        });

        Schema::create('calendar_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('category', 30)->default('academic');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->index(['university_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_entries');
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('academic_sessions');
        Schema::table('students', fn (Blueprint $t) => $t->dropConstrainedForeignId('programme_id'));
        Schema::dropIfExists('programmes');
        Schema::table('departments', fn (Blueprint $t) => $t->dropConstrainedForeignId('faculty_id'));
        Schema::dropIfExists('faculties');
        Schema::table('universities', fn (Blueprint $t) => $t->dropColumn('settings'));
    }
};
