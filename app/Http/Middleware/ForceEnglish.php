<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Staff (teacher/admin) routes are English-only regardless of users.locale. */
class ForceEnglish
{
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale('en');
        Carbon::setLocale('en');

        return $next($request);
    }
}
