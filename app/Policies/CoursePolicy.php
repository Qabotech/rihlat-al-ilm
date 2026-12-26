<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/**
 * Teachers manage their own courses; the admin manages every course,
 * including the academy catalogue (courses with no teacher).
 */
class CoursePolicy
{
    public function manage(User $user, ?Course $course = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && ($course === null || $course->teacher_id === $user->id);
    }
}
