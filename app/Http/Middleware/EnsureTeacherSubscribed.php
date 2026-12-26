<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks teacher endpoints unless the teacher's platform subscription is
 * active. (The spec's "EnsureAdminSubscribed"; admins were renamed teachers.)
 * The super-admin role is never subscription-gated.
 */
class EnsureTeacherSubscribed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return $next($request);
        }

        if (! $user?->isTeacher() || ! $user->hasActiveTeacherSubscription()) {
            return response()->json([
                'code' => 'teacher_subscription_inactive',
                'status' => $user?->teacherProfile?->effectiveStatus() ?? 'inactive',
                'message' => __('messages.teacher_subscription_inactive'),
            ], 403);
        }

        return $next($request);
    }
}
