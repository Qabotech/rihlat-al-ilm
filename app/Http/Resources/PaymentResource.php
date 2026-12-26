<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'child_name' => $this->whenLoaded('student', fn () => $this->student->child_name),
            'amount' => (float) $this->amount,
            'currency' => config('academy.currency'),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'confirmed' => $this->isConfirmed(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'confirmed_by' => $this->whenLoaded('confirmedBy', fn () => $this->confirmedBy?->name),
            'note' => $this->note,
        ];
    }
}
