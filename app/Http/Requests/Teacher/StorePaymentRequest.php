<?php

namespace App\Http\Requests\Teacher;

use App\Support\Timezone;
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

    /** The teacher typed their local time: store it in UTC. */
    protected function prepareForValidation(): void
    {
        $value = $this->input('paid_at');
        if (is_string($value) && $value !== '') {
            try {
                $this->merge(['paid_at' => Timezone::toUtc($value)]);
            } catch (\Throwable) {
                // Left as is: the date rule reports it.
            }
        }
    }
}
