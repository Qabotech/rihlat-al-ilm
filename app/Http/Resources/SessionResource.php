<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ClassSession */
class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'course_title' => $this->whenLoaded('course', fn () => $this->course->translated('title')),
            'session_number' => $this->session_number,
            'level' => $this->level,
            'held_at' => $this->held_at?->toIso8601String(),
            'notes' => $this->notes,
        ];
    }
}
