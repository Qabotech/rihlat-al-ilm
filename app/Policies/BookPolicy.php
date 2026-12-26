<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

/** Teachers manage their own books; the admin manages every book. */
class BookPolicy
{
    public function manage(User $user, ?Book $book = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && ($book === null || $book->teacher_id === $user->id);
    }
}
