<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('title');
            $table->text('content');
            $table->enum('category', ['performance', 'attendance', 'engagement', 'risk', 'recommendation', 'prediction']);
            $table->enum('severity', ['info', 'low', 'medium', 'high', 'critical'])->default('info');
            $table->json('metrics')->nullable();
            $table->json('recommendations')->nullable();
            $table->boolean('is_read')->default(false);
            $table->boolean('is_actioned')->default(false);
            $table->timestamp('generated_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_insights');
    }
};