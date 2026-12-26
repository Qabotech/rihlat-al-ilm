<?php

namespace App\Rules;

use App\Models\TeacherProfile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** The value must be an existing teacher's join code. */
class TeacherCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! TeacherProfile::teacherForCode(is_string($value) ? $value : null)) {
            $fail(__('messages.teacher_code_invalid'));
        }
    }
}
