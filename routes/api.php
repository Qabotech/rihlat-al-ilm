<?php

use App\Http\Controllers\Api\Admin\OverviewController;
use App\Http\Controllers\Api\Admin\TeacherController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LegalController;
use App\Http\Controllers\Api\Student\PortalController;
use App\Http\Controllers\Api\TeacherCodeController;
use App\Http\Controllers\Api\Teacher\NotificationController;
use App\Http\Controllers\Api\Teacher\BookController;
use App\Http\Controllers\Api\Teacher\CatalogueController;
use App\Http\Controllers\Api\Teacher\CertificateController;
use App\Http\Controllers\Api\Teacher\CourseController;
use App\Http\Controllers\Api\Teacher\EnrollmentController;
use App\Http\Controllers\Api\Teacher\LookupController;
use App\Http\Controllers\Api\Teacher\PaymentController;
use App\Http\Controllers\Api\Teacher\SessionController;
use App\Http\Controllers\Api\Teacher\StatsController;
use App\Http\Controllers\Api\Teacher\StudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| JSON API  (/api/*)
|--------------------------------------------------------------------------
| Layering for authenticated routes:
|   auth:sanctum → (terms-exempt routes) → terms → role → subscription
| Only logout, /me, locale and the legal endpoints skip the terms gate.
*/

// ---- Public ---------------------------------------------------------------
Route::get('legal', [LegalController::class, 'index']);
Route::get('legal/{slug}', [LegalController::class, 'show'])->whereIn('slug', ['terms', 'privacy']);

Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
// Who does this teacher code belong to? (shown on the sign-up form; rate-limited against guessing)
Route::get('teacher-code/{code}', [TeacherCodeController::class, 'lookup'])->middleware('throttle:20,1');

Route::middleware('auth:sanctum')->group(function () {

    // ---- Exempt from the terms gate ---------------------------------------
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::patch('me/locale', [AuthController::class, 'updateLocale']);
    Route::put('me/password', [AuthController::class, 'updatePassword'])->middleware('throttle:6,1');
    Route::get('legal-status', [LegalController::class, 'status']);
    Route::post('legal/accept', [LegalController::class, 'accept']);

    // ---- Everything else requires current terms acceptance -----------------
    Route::middleware('terms')->group(function () {

        // A signed-in parent whose child has no teacher yet enters a teacher
        // code (before the plan is active, so no subscription gate).
        Route::post('student/link-teacher', [TeacherCodeController::class, 'link'])
            ->middleware(['role:student', 'throttle:20,1']);

        // Student / parent portal
        Route::prefix('student')
            ->middleware(['role:student', 'student.subscribed'])
            ->controller(PortalController::class)
            ->group(function () {
                Route::get('dashboard', 'dashboard');
                Route::get('courses', 'courses');
                Route::get('books', 'books');
                Route::get('certificates', 'certificates');
                Route::get('certificates/{certificate}/download', 'downloadCertificate');
                Route::get('payments', 'payments');
            });

        // Teacher panel (bilingual). The super-admin uses the same endpoints and
        // sees every student; teachers see only their own.
        Route::prefix('teacher')
            ->middleware(['role:teacher,admin', 'teacher.subscribed'])
            ->group(function () {
                Route::get('lookups', LookupController::class);
                Route::get('code', [TeacherCodeController::class, 'mine'])->middleware('role:teacher');
                Route::post('code/regenerate', [TeacherCodeController::class, 'regenerate'])->middleware('role:teacher');
                Route::get('notifications', [NotificationController::class, 'index']);
                Route::post('notifications/read', [NotificationController::class, 'read']);
                Route::get('stats', StatsController::class);

                Route::apiResource('students', StudentController::class);
                Route::post('students/{student}/sessions', [SessionController::class, 'store']);
                Route::post('students/{student}/enrollments', [EnrollmentController::class, 'store']);
                Route::post('students/{student}/enrollments/{enrollment}/main', [EnrollmentController::class, 'main']);
                Route::delete('students/{student}/enrollments/{enrollment}', [EnrollmentController::class, 'destroy']);
                Route::delete('sessions/{session}', [SessionController::class, 'destroy']);

                Route::get('payments', [PaymentController::class, 'index']);
                Route::post('students/{student}/payments', [PaymentController::class, 'store']);
                Route::post('payments/{payment}/confirm', [PaymentController::class, 'confirm']);

                Route::get('certificates', [CertificateController::class, 'index']);
                Route::post('certificates', [CertificateController::class, 'store']);
                Route::get('certificates/{certificate}/download', [CertificateController::class, 'download']);
                Route::delete('certificates/{certificate}', [CertificateController::class, 'destroy']);

                Route::apiResource('courses', CourseController::class)->except('show');
                Route::apiResource('books', BookController::class)->except('show');
                // The academy catalogue, recommended to teachers: add a copy to your own.
                Route::middleware('role:teacher')->group(function () {
                    Route::get('catalogue', [CatalogueController::class, 'index']);
                    Route::post('catalogue/courses/{course}', [CatalogueController::class, 'addCourse']);
                    Route::post('catalogue/books/{book}', [CatalogueController::class, 'addBook']);
                });
            });

        // Super-admin only: full control of the academy.
        Route::prefix('admin')
            ->middleware(['role:admin'])
            ->group(function () {
                Route::get('overview', [OverviewController::class, 'overview']);
                Route::get('users', [OverviewController::class, 'users']);
                Route::get('legal-acceptances', [OverviewController::class, 'acceptances']);
                Route::get('teachers', [TeacherController::class, 'index']);
                Route::post('teachers', [TeacherController::class, 'store']);
                Route::patch('teachers/{teacher}', [TeacherController::class, 'update']);
                Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy']);
                Route::patch('teachers/{teacher}/subscription', [TeacherController::class, 'updateSubscription']);
            });
    });
});
