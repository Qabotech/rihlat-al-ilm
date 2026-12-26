<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class BookRequest extends FormRequest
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
            'author_en' => ['nullable', 'string', 'max:190'],
            'author_ar' => ['nullable', 'string', 'max:190'],
            'level' => ['nullable', 'integer', 'min:1', 'max:100'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'cover_url' => ['nullable', 'url', 'max:500'],
            // http(s) only: the link is opened by parents, so no javascript: or data: URLs.
            'link_url' => ['nullable', 'url:http,https', 'max:500'],
            'is_available' => ['boolean'],
            'is_required' => ['boolean'],
        ];
    }
}
