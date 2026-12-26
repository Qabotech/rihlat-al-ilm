<?php

namespace App\Http\Requests\Teacher;

use App\Rules\CourseForTeacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('student'));
    }

    public function rules(): array
    {
        return [
            'child_name' => ['sometimes', 'required', 'string', 'max:120'],
            'child_dob' => ['sometimes', 'nullable', 'date', 'before:today'],
            'course_id' => ['sometimes', 'nullable', 'integer', 'exists:courses,id', new CourseForTeacher($this->user())],
            'current_level' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'teacher_id' => [
                Rule::prohibitedIf(! $this->user()->isAdmin()),
                'sometimes', 'nullable', 'integer',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],
        ];
    }
}
