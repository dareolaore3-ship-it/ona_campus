<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campus services: public content (news, campus life, notices, gallery), teaching
 * materials and assignments, library, accommodation, scholarships, documents,
 * support enquiries, and institution verification of parent relationships.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20); // news | campus_life | notice
            $table->string('title');
            $table->string('slug');
            $table->string('excerpt', 300)->nullable();
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->string('image_credit')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['university_id', 'slug']);
            $table->index(['university_id', 'type', 'published_at']);
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('caption', 300)->nullable();
            $table->string('image_path');
            $table->string('credit')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['university_id', 'is_published', 'sort_order']);
        });

        Schema::create('course_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->timestamps();
            $table->index(['course_id', 'created_at']);
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->timestamp('due_at');
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->timestamps();
            $table->index(['course_id', 'due_at']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->timestamp('submitted_at');
            $table->boolean('is_late')->default(false);
            $table->decimal('score', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'student_id']);
        });

        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('author');
            $table->string('isbn', 20)->nullable();
            $table->string('category', 80)->nullable();
            $table->string('shelf', 40)->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->unsignedInteger('copies_total')->default(1);
            $table->unsignedInteger('copies_available')->default(1);
            $table->timestamps();
            $table->unique(['university_id', 'isbn']);
            $table->index(['university_id', 'title']);
        });

        Schema::create('library_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('borrower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('issued_on');
            $table->date('due_on');
            $table->date('returned_on')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->timestamps();
            $table->index(['university_id', 'returned_on', 'due_on']);
            $table->index(['borrower_id', 'returned_on']);
        });

        Schema::create('hostels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('gender', 10)->default('mixed'); // male | female | mixed
            $table->string('warden_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['university_id', 'name']);
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hostel_id')->constrained()->cascadeOnDelete();
            $table->string('number', 20);
            $table->unsignedSmallInteger('capacity');
            $table->decimal('annual_fee', 12, 2)->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['hostel_id', 'number']);
        });

        Schema::create('room_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year', 9);
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('vacated_at')->nullable();
            $table->timestamps();
            $table->index(['hostel_room_id', 'academic_year', 'vacated_at']);
            $table->index(['student_id', 'academic_year']);
        });

        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 12); // scholarship | discount
            $table->string('value_type', 10); // percent | fixed
            $table->decimal('value', 12, 2);
            $table->text('criteria')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['university_id', 'name']);
        });

        Schema::create('scholarship_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->foreignId('awarded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['scholarship_id', 'invoice_id']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category', 40);
            $table->string('visibility', 12); // staff | student | community
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
            $table->index(['university_id', 'visibility']);
            $table->index(['student_id']);
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 20);
            $table->string('category', 30);
            $table->string('subject');
            $table->string('status', 20)->default('open'); // open | answered | closed
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['university_id', 'reference']);
            $table->index(['university_id', 'status']);
        });

        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('from_staff')->default(false);
            $table->timestamps();
        });

        Schema::table('parent_child_links', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable()->after('approved_at');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->string('relationship', 30)->nullable()->after('student_id');
        });

        Schema::table('timetables', function (Blueprint $table) {
            $table->foreignId('venue_id')->nullable()->after('venue')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('timetables', fn (Blueprint $t) => $t->dropConstrainedForeignId('venue_id'));
        Schema::table('parent_child_links', function (Blueprint $t) {
            $t->dropConstrainedForeignId('verified_by');
            $t->dropColumn(['verified_at', 'relationship']);
        });
        foreach (['support_ticket_messages', 'support_tickets', 'documents', 'scholarship_awards', 'scholarships', 'room_allocations', 'hostel_rooms', 'hostels', 'library_loans', 'library_books', 'assignment_submissions', 'assignments', 'course_materials', 'gallery_images', 'posts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
