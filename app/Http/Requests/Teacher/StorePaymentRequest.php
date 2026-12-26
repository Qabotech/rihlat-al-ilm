<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('student'));
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
            'note' => ['nullable', 'string', 'max:255'],
            // Confirm immediately (activates the subscription) …
            'confirm' => ['sometimes', 'boolean'],
            // … for this many months.
            'months' => ['required_if:confirm,true', 'nullable', 'integer', 'min:1', 'max:24'],
        ];
    }
}
