<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /** Parent of the child, or the child's teacher. */
    public function download(User $user, Certificate $certificate): bool
    {
        $student = $certificate->student;

        return $student->user_id === $user->id
            || ($user->isTeacher() && (int) $student->teacher_id === (int) $user->id);
    }

    public function delete(User $user, Certificate $certificate): bool
    {
        return $user->isTeacher() && (int) $certificate->student->teacher_id === (int) $user->id;
    }
}
