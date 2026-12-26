<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A student's courses and their level in each. The main course
 * (students.course_id) is one of them and drives required books and stats.
 */
class EnrollmentService
{
    /**
     * Put the student in a course at a level, or change their level in it.
     * Moving up before the current level's minimum sessions are done needs
     * $override (the teacher confirms they want to move up anyway).
     */
    public function set(Student $student, Course $course, int $level, bool $override = false): Enrollment
    {
        $course->loadMissing('levels');
        if ($level < 1 || $level > max(1, $course->levels->count())) {
            throw ValidationException::withMessages(['current_level' => __('messages.level_out_of_range', ['max' => $course->levels->count()])]);
        }

        $enrollment = Enrollment::firstOrNew(['student_id' => $student->id, 'course_id' => $course->id]);
        if ($enrollment->exists && $level > $enrollment->current_level && ! $override) {
            $needed = (int) $course->levels->firstWhere('level_number', $enrollment->current_level)?->min_sessions;
            $done = $enrollment->sessionsAtLevel();
            if ($needed > 0 && $done < $needed) {
                throw new HttpResponseException(response()->json([
                    'code' => 'min_sessions_not_met',
                    'message' => __('messages.min_sessions_not_met', ['done' => $done, 'needed' => $needed]),
                    'done' => $done,
                    'needed' => $needed,
                ], 422));
            }
        }

        return DB::transaction(function () use ($student, $course, $level, $enrollment) {
            $enrollment->current_level = $level;
            $enrollment->save();

            // Keep the main course in step; the first course becomes the main one.
            if ($student->course_id === null || $student->course_id === $course->id) {
                $student->forceFill(['course_id' => $course->id, 'current_level' => $level])->save();
            }

            return $enrollment;
        });
    }

    /** Make sure the student is in the course (at level 1 when new). */
    public function ensure(Student $student, int $courseId): Enrollment
    {
        $enrollment = Enrollment::where('student_id', $student->id)->where('course_id', $courseId)->first();

        return $enrollment ?? $this->set($student, Course::findOrFail($courseId), 1);
    }

    public function makeMain(Student $student, Enrollment $enrollment): void
    {
        $student->forceFill(['course_id' => $enrollment->course_id, 'current_level' => $enrollment->current_level])->save();
    }

    /** Take the student out of a course; another course becomes main if needed. */
    public function remove(Student $student, Enrollment $enrollment): void
    {
        DB::transaction(function () use ($student, $enrollment) {
            $enrollment->delete();
            if ($student->course_id === $enrollment->course_id) {
                $next = $student->enrollments()->first();
                $student->forceFill(['course_id' => $next?->course_id, 'current_level' => $next?->current_level ?? 1])->save();
            }
        });
    }
}
