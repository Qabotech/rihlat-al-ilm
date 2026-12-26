<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

/** Create/update a course and its ordered level track (EN + AR fields). */
class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaff();
    }

    public function rules(): array
    {
        return [
            'title_en' => ['required', 'string', 'max:190'],
            'title_ar' => ['required', 'string', 'max:190'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'is_available' => ['boolean'],
            'levels' => ['required', 'array', 'min:1', 'max:50'],
            'levels.*.title_en' => ['required', 'string', 'max:190'],
            'levels.*.title_ar' => ['required', 'string', 'max:190'],
            'levels.*.price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'levels.*.min_sessions' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
