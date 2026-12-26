<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\TeacherCode;
use Illuminate\Validation\Rules\Password;

/**
 * Parent/guardian self-registration. The three consent flags are enforced
 * HERE (server-side), never trusted from the checkbox alone.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $minAge = (int) config('legal.minimum_account_holder_age', 18);

        return [
            'teacher_code' => ['required', 'string', 'max:20', new TeacherCode],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'phone' => ['nullable', 'string', 'max:32'],
            'locale' => ['required', 'in:ar,en'],
            'child_name' => ['required', 'string', 'max:120'],
            'child_dob' => ['required', 'date', 'before:today', 'after:'.now()->subYears($minAge)->toDateString()],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'terms_accepted' => ['accepted'],
            'privacy_accepted' => ['accepted'],
            'guardian_consent' => ['accepted'],
        ];
    }
}
