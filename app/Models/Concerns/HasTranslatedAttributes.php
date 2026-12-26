<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\App;

/**
 * Bilingual columns are stored side by side (title_en / title_ar). This helper
 * picks the value for the current request locale, falling back to the other.
 */
trait HasTranslatedAttributes
{
    public function translated(string $base, ?string $locale = null): ?string
    {
        $locale = $locale ?: App::getLocale();
        $other = $locale === 'ar' ? 'en' : 'ar';

        return $this->{"{$base}_{$locale}"} ?: $this->{"{$base}_{$other}"};
    }
}
