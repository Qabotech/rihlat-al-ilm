<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Both language columns are always included (staff forms edit both); `title` /
 * `description` are resolved for the request locale for the student UI.
 *
 * @mixin \App\Models\Course
 */
class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translated('title'),
            'description' => $this->translated('description'),
            'title_en' => $this->title_en,
            'title_ar' => $this->title_ar,
            'description_en' => $this->description_en,
            'description_ar' => $this->description_ar,
            'level_min' => $this->level_min,
            'level_max' => $this->level_max,
            'is_available' => $this->is_available,
            'levels' => $this->whenLoaded('levels', fn () => $this->levels->map(fn ($l) => [
                'id' => $l->id,
                'level_number' => $l->level_number,
                'title' => $l->translated('title'),
                'title_en' => $l->title_en,
                'title_ar' => $l->title_ar,
                'price' => $l->price !== null ? (float) $l->price : null,
                'min_sessions' => $l->min_sessions,
            ])),
            'books_count' => $this->whenCounted('books'),
            'teacher_id' => $this->teacher_id,
            'teacher_name' => $this->whenLoaded('teacher', fn () => $this->teacher?->name),
            'source_course_id' => $this->source_course_id,
        ];
    }
}
