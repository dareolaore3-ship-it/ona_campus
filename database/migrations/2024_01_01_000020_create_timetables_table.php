<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->enum('year', ['1', '2', '3', '4', '5', '6']);
            $table->enum('semester', ['1', '2', '3']);
            $table->string('academic_year');
            $table->enum('day', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
            $table->time('start_time');
            $table->time('end_time');
            $table->string('venue');
            $table->timestamps();
            $table->index(['department_id', 'year', 'semester', 'academic_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetables');
    }
};
