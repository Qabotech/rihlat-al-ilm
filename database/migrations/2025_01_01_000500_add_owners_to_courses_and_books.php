<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Each teacher owns their courses and books. Rows with no teacher form the
 * academy catalogue, managed by the admin and recommended to every teacher.
 * A teacher who adds a catalogue item gets their own copy; source_*_id
 * remembers where it came from so it is no longer recommended to them.
 * Existing rows stay in the catalogue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('source_course_id')->nullable()->after('teacher_id')->constrained('courses')->nullOnDelete();
        });
        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('source_book_id')->nullable()->after('teacher_id')->constrained('books')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_book_id');
            $table->dropConstrainedForeignId('teacher_id');
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_course_id');
            $table->dropConstrainedForeignId('teacher_id');
        });
    }
};
