<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Each course level has its own price and minimum number of sessions.
 * A student can take several courses, each at its own level (enrollments).
 * students.course_id / current_level stay as the student's main course.
 * Sessions record the level they were held at, to count progress per level.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_levels', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('title_ar');
            $table->unsignedSmallInteger('min_sessions')->nullable()->after('price');
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedSmallInteger('level')->nullable()->after('course_id');
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('current_level')->default(1);
            $table->timestamps();
            $table->unique(['student_id', 'course_id']);
        });

        // Every student's existing course becomes their first enrollment.
        $now = now();
        DB::table('students')->whereNotNull('course_id')->orderBy('id')->each(function ($s) use ($now) {
            DB::table('enrollments')->insert([
                'student_id' => $s->id, 'course_id' => $s->course_id,
                'current_level' => $s->current_level ?: 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::table('sessions', fn (Blueprint $table) => $table->dropColumn('level'));
        Schema::table('course_levels', function (Blueprint $table) {
            $table->dropColumn(['price', 'min_sessions']);
        });
    }
};
