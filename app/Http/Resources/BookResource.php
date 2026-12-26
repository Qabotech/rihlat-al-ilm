<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Book */
class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translated('title'),
            'author' => $this->translated('author'),
            'title_en' => $this->title_en,
            'title_ar' => $this->title_ar,
            'author_en' => $this->author_en,
            'author_ar' => $this->author_ar,
            'level' => $this->level,
            'course_id' => $this->course_id,
            'course_title' => $this->whenLoaded('course', fn () => $this->course?->translated('title')),
            'cover_url' => $this->cover_url,
            'link_url' => $this->link_url,
            'is_available' => $this->is_available,
            'is_required' => $this->is_required,
            'teacher_id' => $this->teacher_id,
            'teacher_name' => $this->whenLoaded('teacher', fn () => $this->teacher?->name),
            'source_book_id' => $this->source_book_id,
        ];
    }
}
