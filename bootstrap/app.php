<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureStudentSubscribed;
use App\Http\Middleware\EnsureTeacherSubscribed;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetTimezone;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Sanctum SPA (cookie) auth for first-party requests; bearer tokens
        // keep working for the native WebView wrapper.
        $middleware->statefulApi();

        // Locale for every API request (runs after the session is started).
        $middleware->appendToGroup('api', SetLocale::class);
        // Display time zone from the device (dates stay stored in UTC).
        $middleware->appendToGroup('api', SetTimezone::class);

        $middleware->alias([
            'role' => EnsureRole::class,
            'terms' => EnsureTermsAccepted::class,
            'student.subscribed' => EnsureStudentSubscribed::class,
            'teacher.subscribed' => EnsureTeacherSubscribed::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Consistent, localized JSON errors for the SPA under /api/*.
        $api = fn (Request $r) => $r->is('api/*') || $r->expectsJson();

        $exceptions->render(function (AuthenticationException $e, Request $r) use ($api) {
            if ($api($r)) {
                return response()->json(['code' => 'unauthenticated', 'message' => __('messages.unauthenticated')], 401);
            }
        });
        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $r) use ($api) {
            if ($api($r)) {
                return response()->json(['code' => 'forbidden', 'message' => __('messages.forbidden')], 403);
            }
        });
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $r) use ($api) {
            if ($api($r)) {
                return response()->json(['code' => 'not_found', 'message' => __('messages.not_found')], 404);
            }
        });
    })->create();
