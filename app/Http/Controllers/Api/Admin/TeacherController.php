<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherSubscriptionRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Super-admin: manage teachers and switch their platform subscriptions. */
class TeacherController extends Controller
{
    public function index(): JsonResponse
    {
        $teachers = User::where('role', User::ROLE_TEACHER)
            ->with('teacherProfile')
            ->withCount('taughtStudents')
            ->orderBy('name')
            ->get()
            ->map(fn (User $t) => $this->present($t));

        return response()->json(['teachers' => $teachers]);
    }

    public function store(StoreTeacherRequest $request): JsonResponse
    {
        $data = $request->validated();

        $teacher = DB::transaction(function () use ($data) {
            $teacher = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'role' => User::ROLE_TEACHER,
                'locale' => $data['locale'] ?? 'ar',
            ]);
            $teacher->teacherProfile()->create([
                'subscription_status' => $data['subscription_status'],
                'subscription_expires_at' => $data['subscription_expires_at'] ?? null,
            ]);

            return $teacher;
        });

        return response()->json(['teacher' => $this->present($teacher->load('teacherProfile')->loadCount('taughtStudents'))], 201);
    }

    public function updateSubscription(UpdateTeacherSubscriptionRequest $request, User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);

        $profile = $teacher->teacherProfile()->firstOrCreate([], ['subscription_status' => 'inactive']);
        $this->authorize('update', $profile);
        $profile->update($request->validated());

        return response()->json(['teacher' => $this->present($teacher->fresh('teacherProfile')->loadCount('taughtStudents'))]);
    }

    private function present(User $t): array
    {
        return [
            'id' => $t->id,
            'name' => $t->name,
            'email' => $t->email,
            'phone' => $t->phone,
            'students_count' => $t->taught_students_count ?? 0,
            'subscription_status' => $t->teacherProfile?->effectiveStatus() ?? 'inactive',
            'subscription_expires_at' => $t->teacherProfile?->subscription_expires_at?->toIso8601String(),
        ];
    }
}
