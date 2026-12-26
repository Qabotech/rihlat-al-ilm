<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the Laravel + Carbon locale for every API request.
 *  - authenticated student : users.locale
 *  - teacher / admin       : always "en" (staff UI is English-only)
 *  - guest                 : X-Locale header (sent by the SPA) or Accept-Language
 */
class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum') ?? $request->user();

        if ($user) {
            $locale = $user->effectiveLocale();
        } else {
            $locale = $request->header('X-Locale') ?: $request->getPreferredLanguage(self::SUPPORTED);
            if (! in_array($locale, self::SUPPORTED, true)) {
                $locale = config('app.locale', 'ar');
            }
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }
}
