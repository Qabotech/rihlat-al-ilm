<?php

namespace App\Http\Requests;

use App\Services\LegalService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Re-acceptance. The client must explicitly tick every outstanding document;
 * the server checks the submitted set covers ALL of them.
 */
class AcceptLegalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['string', 'in:terms,privacy,guardian_consent'],
            // true = accept the scheduled (upcoming) versions early, from the banner.
            'upcoming' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $required = app(LegalService::class)->requiredSlugsFor($this->user());
            $submitted = (array) $this->input('documents', []);

            foreach ($submitted as $slug) {
                if (! in_array($slug, $required, true)) {
                    $v->errors()->add('documents', __('validation.in', ['attribute' => __('validation.attributes.documents')]));
                }
            }
            $outstanding = $this->boolean('upcoming')
                ? array_keys(app(LegalService::class)->upcomingFor($this->user()))
                : array_keys(app(LegalService::class)->outstandingFor($this->user()));
            foreach ($outstanding as $slug) {
                if (! in_array($slug, $submitted, true)) {
                    $key = $slug === 'guardian_consent' ? 'guardian_consent' : $slug.'_accepted';
                    $v->errors()->add($key, __("validation.custom.{$key}.accepted"));
                }
            }
        }];
    }
}
