<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\UpdateLocaleRequest;
use App\Http\Resources\SubscriptionResource;
use App\Http\Resources\UserResource;
use App\Models\LegalAcceptance;
use App\Models\User;
use App\Models\TeacherProfile;
use App\Notifications\FamilyJoined;
use App\Services\LegalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Validation\ValidationException;

/**
 * Authentication for both transports:
 *  - SPA in the browser: Sanctum cookie session (call /sanctum/csrf-cookie first)
 *  - native WebView wrapper: send `device_name` to receive a bearer token
 */
class AuthController extends Controller
{
    public function __construct(private LegalService $legal) {}

    /** Parent/guardian self-registration with server-enforced consents. */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $teacher = TeacherProfile::teacherForCode($data['teacher_code']);

        $user = DB::transaction(function () use ($data, $request, $teacher) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'locale' => $data['locale'],
                'role' => User::ROLE_STUDENT,
            ]);

            // The child is linked to the teacher whose code the parent entered.
            $student = $user->student()->create([
                'teacher_id' => $teacher->id,
                'child_name' => $data['child_name'],
                'child_dob' => $data['child_dob'],
                'course_id' => $data['course_id'] ?? null,
                'current_level' => 1,
            ]);
            $student->subscriptions()->create(['status' => 'pending', 'amount' => 0]);

            // Record every consent against the CURRENT versions (append-only).
            $this->legal->recordAcceptance($user, ['terms', 'privacy', LegalAcceptance::GUARDIAN_CONSENT], $request);

            return $user;
        });

        // Tell the teacher a new family is waiting for their plan to be activated.
        $teacher->notify(new FamilyJoined($user->student));

        return response()->json(
            ['message' => __('messages.registered')] + $this->startSession($request, $user),
            201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Auth::guard('web')->getProvider()->validateCredentials($user, $credentials)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return response()->json($this->startSession($request, $user));
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        // Bearer token → revoke it; cookie session → invalidate it.
        $token = $user?->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => __('messages.logged_out')]);
    }

    /** Everything the SPA needs to decide where to route the user. */
    public function me(Request $request): JsonResponse
    {
        return response()->json($this->profilePayload($request->user()));
    }

    /** Persist the language choice on the user record (every role). */
    public function updateLocale(UpdateLocaleRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['locale' => $request->validated('locale')]);
        app()->setLocale($user->locale);
        \Carbon\Carbon::setLocale($user->locale);

        return response()->json(['message' => __('messages.locale_updated'), 'locale' => $user->effectiveLocale()]);
    }

    /**
     * Change your own password. Every other sign-in (other browsers and app
     * tokens) is signed out; this one stays signed in.
     */
    public function updatePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['password' => $request->validated('password')])->save();

        // A bearer-token sign-in keeps its own token; a cookie sign-in has none.
        $current = $user->currentAccessToken();
        $user->tokens()->when($current instanceof PersonalAccessToken, fn ($q) => $q->whereKeyNot($current->getKey()))->delete();
        if ($request->hasSession()) {
            DB::table(config('session.table', 'http_sessions'))->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())->delete();
            $request->session()->regenerate();
        }

        return response()->json(['message' => __('messages.password_changed')]);
    }

    // ---------------------------------------------------------------------

    private function startSession(Request $request, User $user): array
    {
        $payload = $this->profilePayload($user);

        if ($request->filled('device_name') || ! $request->hasSession()) {
            $payload['token'] = $user->createToken($request->input('device_name', 'webview'))->plainTextToken;
            $payload['token_type'] = 'Bearer';
        } else {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return $payload;
    }

    public function profilePayload(User $user): array
    {
        $user->loadMissing('student.latestSubscription', 'student.course', 'student.teacher', 'teacherProfile');
        $acceptances = $this->legal->latestAcceptances($user);

        $payload = [
            'user' => new UserResource($user),
            'legal' => [
                'outstanding' => $this->legal->outstandingFor($user),
                'upcoming' => $this->legal->upcomingFor($user),
                'current' => $this->legal->currentVersions(),
                'accepted' => $acceptances->map(fn (LegalAcceptance $a) => [
                    'slug' => $a->document_slug,
                    'version' => $a->document_version,
                    'accepted_at' => $a->accepted_at->toIso8601String(),
                ])->values(),
            ],
        ];

        if ($user->isStudent()) {
            $s = $user->student;
            $payload['student'] = $s ? [
                'id' => $s->id,
                'child_name' => $s->child_name,
                'subscription_status' => $s->subscriptionStatus(),
                'subscription' => $s->latestSubscription ? new SubscriptionResource($s->latestSubscription) : null,
                'teacher_name' => $s->teacher?->name,
                'has_teacher' => $s->teacher_id !== null,
            ] : null;
        }

        if ($user->isTeacher()) {
            $p = $user->teacherProfile;
            $payload['teacher'] = [
                'subscription_status' => $p?->effectiveStatus() ?? 'inactive',
                'subscription_expires_at' => $p?->subscription_expires_at?->toIso8601String(),
                'code' => $p?->code,
            ];
        }

        return $payload;
    }
}
