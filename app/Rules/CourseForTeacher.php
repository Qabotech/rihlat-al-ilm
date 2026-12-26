<?php

namespace App\Rules;

use App\Models\Course;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The course must belong to the given teacher. With no teacher (the admin
 * acting, or a parent registering without one) any existing course is accepted.
 */
class CourseForTeacher implements ValidationRule
{
    public function __construct(private ?User $teacher) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $course = Course::find($value);
        if (! $course) {
            $fail('validation.exists')->translate();

            return;
        }
        if ($this->teacher && $this->teacher->isTeacher() && $course->teacher_id !== $this->teacher->id) {
            $fail('messages.course_not_yours')->translate();
        }
    }
}
