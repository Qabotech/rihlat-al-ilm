<?php

namespace App\Policies;

use App\Models\TeacherProfile;
use App\Models\User;

/** Only the super-admin manages teacher subscriptions. */
class TeacherProfilePolicy
{
    public function update(User $user, TeacherProfile $profile): bool
    {
        return $user->isAdmin();
    }
}
