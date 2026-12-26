<?php

namespace App\Providers;

use App\Models\ClassSession;
use App\Models\User;
use App\Policies\ClassSessionPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Login: 5 attempts/minute per email+IP, plus 20/minute per IP.
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(10)->by($r->ip()));

        // ClassSession's policy name does not follow the auto-discovery convention.
        Gate::policy(ClassSession::class, ClassSessionPolicy::class);

        // {teacher} route parameter resolves to a User.
        Route::model('teacher', User::class);
    }
}
