<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherSubscriptionRequest;
use App\Models\Book;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Super-admin: create, edit and remove teacher accounts, and switch their platform subscriptions. */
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

    /** Edit the account (name, email, phone, language) and optionally set a new password. */
    public function update(UpdateTeacherRequest $request, User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);

        $data = $request->validated();
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $teacher->update($data);

        if (isset($data['password'])) {
            // A new password signs the teacher out of every app/device.
            $teacher->tokens()->delete();
        }

        return response()->json(['teacher' => $this->present($teacher->fresh('teacherProfile')->loadCount('taughtStudents'))]);
    }

    /**
     * Remove a teacher account. Their students are kept and become unassigned
     * (FK nullOnDelete); sessions, payments and certificates stay, with the
     * "confirmed by / issued by" link cleared. Legal acceptances are kept.
     */
    public function destroy(User $teacher): JsonResponse
    {
        abort_unless(request()->user()->isAdmin(), 403);
        abort_unless($teacher->isTeacher(), 404);

        $unassigned = $teacher->taughtStudents()->count();
        DB::transaction(function () use ($teacher) {
            // Their courses and books pass to the academy, hidden, so the admin
            // can keep or delete them; students' records stay intact.
            Course::where('teacher_id', $teacher->id)->update(['teacher_id' => null, 'is_available' => false]);
            Book::where('teacher_id', $teacher->id)->update(['teacher_id' => null, 'is_available' => false]);
            $teacher->tokens()->delete();
            $teacher->teacherProfile()->delete();
            $teacher->delete();
        });

        return response()->json(['message' => __('messages.teacher_deleted'), 'unassigned_students' => $unassigned]);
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
            'locale' => $t->locale,
            'code' => $t->teacherProfile?->code,
            'students_count' => $t->taught_students_count ?? 0,
            'subscription_status' => $t->teacherProfile?->effectiveStatus() ?? 'inactive',
            'subscription_expires_at' => $t->teacherProfile?->subscription_expires_at?->toIso8601String(),
        ];
    }
}
