<?php

namespace App\Http\Requests\Teacher;

use App\Rules\CourseForTeacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** A teacher (or admin) signs a family into the app by creating the parent account + child. */
class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaff();
    }

    public function rules(): array
    {
        return [
            'parent_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'phone' => ['nullable', 'string', 'max:32'],
            'locale' => ['required', 'in:ar,en'],
            'child_name' => ['required', 'string', 'max:120'],
            'child_dob' => ['nullable', 'date', 'before:today'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id', new CourseForTeacher($this->user())],
            'current_level' => ['nullable', 'integer', 'min:1', 'max:100'],
            // Only the super-admin may assign a student to another teacher.
            'teacher_id' => [
                Rule::prohibitedIf(! $this->user()->isAdmin()),
                'nullable', 'integer',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],
        ];
    }
}
