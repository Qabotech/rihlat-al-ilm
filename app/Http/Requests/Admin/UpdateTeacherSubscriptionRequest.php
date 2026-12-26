<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTeacherSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'subscription_status' => ['required', 'in:active,inactive,expired'],
            'subscription_expires_at' => ['nullable', 'date'],
        ];
    }
}
