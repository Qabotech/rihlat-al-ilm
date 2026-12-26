<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreStudentRequest;
use App\Http\Requests\Teacher\UpdateStudentRequest;
use App\Http\Resources\CertificateResource;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SessionResource;
use App\Http\Resources\StudentResource;
use App\Http\Resources\SubscriptionResource;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "My Students". Teachers only ever see rows where teacher_id = their id
 * (Student::visibleTo + StudentPolicy). The super-admin sees all and may
 * filter by ?teacher_id=.
 */
class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $students = Student::query()
            ->visibleTo($user)
            ->when($user->isAdmin() && $request->filled('teacher_id'), fn ($q) => $request->input('teacher_id') === 'none'
                ? $q->whereNull('teacher_id')
                : $q->where('teacher_id', $request->integer('teacher_id')))
            ->when($request->filled('q'), fn ($q) => $q->where('child_name', 'like', '%'.$request->input('q').'%'))
            ->with(['user', 'course', 'latestSubscription', 'teacher:id,name'])
            ->withCount('sessions')
            ->withSum(['payments as paid_total' => fn ($q) => $q->whereNotNull('confirmed_at')], 'amount')
            ->orderBy('child_name')
            ->get();

        return response()->json(['students' => StudentResource::collection($students)]);
    }

    /** Creating a student = signing the family into the app (parent account + child). */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $actor = $request->user();

        $student = DB::transaction(function () use ($data, $actor) {
            $parent = User::create([
                'name' => $data['parent_name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'locale' => $data['locale'],
                'role' => User::ROLE_STUDENT,
            ]);

            $student = $parent->student()->create([
                'teacher_id' => $actor->isAdmin() ? ($data['teacher_id'] ?? null) : $actor->id,
                'course_id' => $data['course_id'] ?? null,
                'child_name' => $data['child_name'],
                'child_dob' => $data['child_dob'] ?? null,
                'current_level' => $data['current_level'] ?? 1,
            ]);
            $student->subscriptions()->create(['status' => 'pending', 'amount' => 0]);

            // No acceptance is recorded on the parent's behalf: on first login
            // the terms gate makes the parent accept terms, privacy and consent.
            return $student;
        });

        return response()->json(['student' => new StudentResource($student->load('user', 'course', 'latestSubscription'))], 201);
    }

    /** Detail: level, sessions, total paid, payment history, subscription, certificates. */
    public function show(Request $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        $student->load(['user', 'course.levels', 'latestSubscription', 'teacher:id,name'])->loadCount('sessions');

        return response()->json([
            'student' => new StudentResource($student),
            'total_paid' => $student->totalPaid(),
            'currency' => config('academy.currency'),
            'payments' => PaymentResource::collection($student->payments()->with('confirmedBy')->get()),
            'subscriptions' => SubscriptionResource::collection($student->subscriptions()->get()),
            'sessions' => SessionResource::collection($student->sessions()->with('course')->get()),
            'enrollments' => EnrollmentResource::collection($student->enrollments()->with('course.levels')->get()->each->setRelation('student', $student)),
            'certificates' => CertificateResource::collection($student->certificates()->with('course', 'issuedBy')->get()),
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($student, $data) {
            if (array_key_exists('phone', $data)) {
                $student->user->update(['phone' => $data['phone']]);
                unset($data['phone']);
            }
            $student->update($data);
        });

        return response()->json(['student' => new StudentResource($student->fresh(['user', 'course', 'latestSubscription', 'teacher']))]);
    }

    public function destroy(Request $request, Student $student): JsonResponse
    {
        $this->authorize('delete', $student);

        // Deleting the parent account cascades to the child's records;
        // legal_acceptances rows are kept (user_id set null) as an audit trail.
        DB::transaction(fn () => $student->user->delete());

        return response()->json(['deleted' => true]);
    }
}
