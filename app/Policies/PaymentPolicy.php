<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function confirm(User $user, Payment $payment): bool
    {
        return $user->isTeacher() && (int) $payment->student->teacher_id === (int) $user->id;
    }
}
