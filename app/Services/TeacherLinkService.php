<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use App\Notifications\FamilyJoined;

/** Links a family to a teacher by the teacher's code and tells the teacher. */
class TeacherLinkService
{
    public function link(Student $student, User $teacher): void
    {
        $student->update(['teacher_id' => $teacher->id]);
        $teacher->notify(new FamilyJoined($student));
    }
}
