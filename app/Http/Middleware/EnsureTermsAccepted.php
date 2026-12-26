<?php

namespace App\Http\Middleware;

use App\Services\LegalService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side legal gate for EVERY authenticated route (all roles). If the user
 * has not accepted the current version of each required document, respond
 * 409 {code: "terms_outdated", outstanding: {...}} — the SPA's axios
 * interceptor routes that to the AcceptTerms screen.
 *
 * Exempt routes (logout, /me, legal documents, acceptance) are simply not
 * placed behind this middleware in routes/api.php.
 */
class EnsureTermsAccepted
{
    public function __construct(private LegalService $legal) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $outstanding = $this->legal->outstandingFor($user);
            if ($outstanding !== []) {
                return response()->json([
                    'code' => 'terms_outdated',
                    'message' => __('messages.terms_outdated'),
                    'outstanding' => $outstanding,
                ], 409);
            }
        }

        return $next($request);
    }
}
