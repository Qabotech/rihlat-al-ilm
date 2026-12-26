<?php

namespace App\Policies;

use App\Models\ClassSession;
use App\Models\User;

class ClassSessionPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function delete(User $user, ClassSession $session): bool
    {
        return $user->isTeacher() && (int) $session->student->teacher_id === (int) $user->id;
    }
}
