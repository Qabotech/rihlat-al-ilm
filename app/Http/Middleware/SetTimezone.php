<?php

namespace App\Http\Middleware;

use App\Support\Timezone;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the request's display time zone from the X-Timezone header the app
 * sends (the device's zone), else the user's saved one. A signed-in user's
 * saved zone follows their device, so server-written dates match it too.
 */
class SetTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum') ?? $request->user();
        $device = $request->header('X-Timezone');
        $device = Timezone::isValid($device) ? $device : null;

        if ($user && $device && $user->timezone !== $device) {
            $user->forceFill(['timezone' => $device])->saveQuietly();
        }

        $tz = $device ?? ($user && Timezone::isValid($user->timezone) ? $user->timezone : null);
        if ($tz) {
            config(['academy.display_timezone' => $tz]);
        }

        return $next($request);
    }
}
