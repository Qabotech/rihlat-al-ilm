<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks student/parent endpoints unless the child's latest subscription is
 * active. Returns 403 with a machine-readable code the SPA routes on.
 */
class EnsureStudentSubscribed
{
    public function handle(Request $request, Closure $next): Response
    {
        $student = $request->user()?->student()->with('latestSubscription')->first();

        if (! $student) {
            return response()->json(['code' => 'no_student_profile', 'message' => __('messages.no_student_profile')], 403);
        }

        if (! $student->hasActiveSubscription()) {
            $status = $student->subscriptionStatus();

            return response()->json([
                'code' => $status === 'expired' ? 'subscription_expired' : 'subscription_pending',
                'status' => $status,
                'message' => __($status === 'expired' ? 'messages.subscription_expired' : 'messages.subscription_pending'),
            ], 403);
        }

        $request->attributes->set('student', $student);

        return $next($request);
    }
}
