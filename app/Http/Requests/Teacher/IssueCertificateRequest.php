<?php

namespace App\Http\Requests\Teacher;

use App\Rules\CourseForTeacher;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;

class IssueCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $student = Student::find($this->input('student_id'));

        return $student === null || $this->user()->can('update', $student); // null → fails validation below
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'course_id' => ['required', 'integer', 'exists:courses,id', new CourseForTeacher($this->user())],
            'level' => ['required', 'integer', 'min:1', 'max:100'],
            // Defaults to the student's locale when omitted.
            'locale' => ['nullable', 'in:ar,en'],
        ];
    }
}
