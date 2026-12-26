<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

/**
 * Teacher isolation: a teacher may only touch students where
 * students.teacher_id = their id. The super-admin may touch every student.
 * The parent may view only their own child.
 */
class StudentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isTeacher();
    }

    public function view(User $user, Student $student): bool
    {
        return $this->owns($user, $student) || $student->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    public function update(User $user, Student $student): bool
    {
        return $this->owns($user, $student);
    }

    public function delete(User $user, Student $student): bool
    {
        return $this->owns($user, $student);
    }

    private function owns(User $user, Student $student): bool
    {
        return $user->isTeacher() && (int) $student->teacher_id === (int) $user->id;
    }
}
