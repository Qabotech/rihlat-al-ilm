<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payment')->student);
    }

    public function rules(): array
    {
        return ['months' => ['required', 'integer', 'min:1', 'max:24']];
    }
}
