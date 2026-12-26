<?php

namespace App\Http\Requests\Teacher;

use App\Rules\CourseForTeacher;
use App\Support\Timezone;
use Illuminate\Foundation\Http\FormRequest;

class StoreSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('student'));
    }

    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id', new CourseForTeacher($this->user())],
            'held_at' => ['required', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** The teacher typed their local time: store it in UTC. */
    protected function prepareForValidation(): void
    {
        $value = $this->input('held_at');
        if (is_string($value) && $value !== '') {
            try {
                $this->merge(['held_at' => Timezone::toUtc($value)]);
            } catch (\Throwable) {
                // Left as is: the date rule reports it.
            }
        }
    }
}
