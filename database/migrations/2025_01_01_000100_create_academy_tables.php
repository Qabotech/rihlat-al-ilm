<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core academy domain. Written with portable column types only, so the same
 * schema runs on SQLite (dev), MySQL and PostgreSQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Teacher subscription to the platform (toggled by the super-admin).
        Schema::create('teacher_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('subscription_status', 16)->default('inactive'); // active|inactive|expired
            $table->timestamp('subscription_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title_en');
            $table->string('title_ar');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->unsignedSmallInteger('level_min')->default(1);
            $table->unsignedSmallInteger('level_max')->default(1);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });

        // Ordered level track per course ("level track" = per-course).
        Schema::create('course_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('level_number');
            $table->string('title_en');
            $table->string('title_ar');
            $table->timestamps();
            $table->unique(['course_id', 'level_number']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            // The owning teacher ("admin_id" in the original spec).
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('child_name');
            $table->date('child_dob')->nullable();
            $table->unsignedSmallInteger('current_level')->default(1);
            $table->timestamps();
            $table->index('teacher_id');
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending'); // pending|active|expired
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->timestamp('paid_at');
            $table->foreignId('confirmed_by_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title_en');
            $table->string('title_ar');
            $table->string('author_en')->nullable();
            $table->string('author_ar')->nullable();
            $table->unsignedSmallInteger('level')->nullable();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cover_url')->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_required')->default(false);
            $table->timestamps();
        });

        // Class sessions attended (model: ClassSession).
        Schema::create('sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('session_number');
            $table->timestamp('held_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('level');
            $table->string('locale', 2)->default('ar');
            $table->timestamp('issued_at');
            $table->string('pdf_path')->nullable();
            $table->foreignId('issued_by_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['certificates', 'sessions', 'books', 'payments', 'subscriptions', 'students', 'course_levels', 'courses', 'teacher_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
