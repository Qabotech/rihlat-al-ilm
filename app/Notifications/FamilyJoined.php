<?php

namespace App\Notifications;

use App\Models\Student;
use Illuminate\Notifications\Notification;

/**
 * Sent to a teacher when a parent links their child with the teacher's code
 * (at sign-up or later from the waiting screen). The teacher then records and
 * confirms the payment to activate the plan. Text is built by the UI from
 * this data so it shows in the teacher's own language.
 */
class FamilyJoined extends Notification
{
    public function __construct(private Student $student) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->student->loadMissing('user');

        return [
            'kind' => 'family_joined',
            'student_id' => $this->student->id,
            'child_name' => $this->student->child_name,
            'parent_name' => $this->student->user?->name,
            'parent_email' => $this->student->user?->email,
        ];
    }
}
