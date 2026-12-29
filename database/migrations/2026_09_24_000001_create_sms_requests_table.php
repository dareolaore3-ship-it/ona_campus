<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_requests', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->nullable();
            $table->string('provider_message_id')->nullable()->unique();
            $table->string('direction')->default('inbound');
            $table->string('sender_phone', 20)->nullable()->index();
            $table->string('message_body', 500)->nullable();
            $table->string('command', 50)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('parents')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('authorization_status', 50)->nullable()->index();
            $table->string('result_status', 50)->nullable();
            $table->string('provider_status', 50)->nullable();
            $table->string('error_code', 100)->nullable();
            $table->text('response_body')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_requests');
    }
};
