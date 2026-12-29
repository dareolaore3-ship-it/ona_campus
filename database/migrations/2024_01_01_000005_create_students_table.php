<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('university_id')->constrained()->onDelete('cascade');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('student_id')->unique();
            $table->enum('year', ['1', '2', '3', '4', '5', '6'])->default('1');
            $table->enum('semester', ['1', '2', '3'])->default('1');
            $table->enum('enrollment_status', ['active', 'inactive', 'graduated', 'suspended', 'transferred'])->default('active');
            $table->date('enrollment_date')->nullable();
            $table->decimal('cgpa', 3, 2)->nullable();
            $table->integer('total_credits')->default(0);
            $table->json('academic_history')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};