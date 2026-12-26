<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One course a student takes: their level, that level's price and minimum
 * sessions, and how many sessions they have had at it.
 *
 * @mixin \App\Models\Enrollment
 */
class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $levels = $this->course?->levels ?? collect();
        $level = $levels->firstWhere('level_number', $this->current_level);

        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'course_title' => $this->course?->translated('title'),
            'is_main' => $this->student && $this->student->course_id === $this->course_id,
            'current_level' => $this->current_level,
            'level_count' => $levels->count(),
            'level_title' => $level?->translated('title'),
            'price' => $level?->price !== null ? (float) $level->price : null,
            'min_sessions' => $level?->min_sessions,
            'sessions_at_level' => $this->sessionsAtLevel(),
            'levels' => $levels->map(fn ($l) => [
                'level_number' => $l->level_number,
                'title' => $l->translated('title'),
                'price' => $l->price !== null ? (float) $l->price : null,
                'min_sessions' => $l->min_sessions,
            ])->values(),
        ];
    }
}
