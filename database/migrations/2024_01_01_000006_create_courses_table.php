<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->onDelete('cascade');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lecturer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('credits')->default(3);
            $table->enum('year', ['1', '2', '3', '4', '5', '6'])->default('1');
            $table->enum('semester', ['1', '2', '3'])->default('1');
            $table->enum('type', ['core', 'elective', 'practical', 'theory'])->default('core');
            $table->integer('hours_per_week')->default(3);
            $table->integer('max_students')->nullable();
            $table->enum('status', ['active', 'inactive', 'upcoming', 'completed'])->default('active');
            $table->json('prerequisites')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};