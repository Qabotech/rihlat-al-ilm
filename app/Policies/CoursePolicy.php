<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/** The course & book catalogue is shared; any staff member may manage it. */
class CoursePolicy
{
    public function manage(User $user, ?Course $course = null): bool
    {
        return $user->isStaff();
    }
}
