<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Student */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'child_name' => $this->child_name,
            'child_dob' => $this->child_dob?->toDateString(),
            'current_level' => $this->current_level,
            'course_id' => $this->course_id,
            'course' => new CourseResource($this->whenLoaded('course')),
            'teacher_id' => $this->teacher_id,
            'teacher_name' => $this->whenLoaded('teacher', fn () => $this->teacher?->name),
            'parent' => new UserResource($this->whenLoaded('user')),
            'subscription_status' => $this->subscriptionStatus(),
            'subscription' => new SubscriptionResource($this->whenLoaded('latestSubscription')),
            'sessions_count' => $this->whenCounted('sessions'),
            'paid_total' => $this->when(isset($this->paid_total), fn () => round((float) $this->paid_total, 2)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
