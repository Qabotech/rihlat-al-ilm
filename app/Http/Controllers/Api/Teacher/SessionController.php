<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreSessionRequest;
use App\Http\Resources\SessionResource;
use App\Models\ClassSession;
use App\Models\Student;
use App\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function __construct(private EnrollmentService $enrollments) {}

    public function store(StoreSessionRequest $request, Student $student): JsonResponse
    {
        $data = $request->validated();
        // A lesson in a course means the student takes it; it counts at their level in it.
        $data['level'] = $this->enrollments->ensure($student, $data['course_id'])->current_level;
        $next = (int) $student->sessions()->where('course_id', $data['course_id'])->max('session_number') + 1;

        $session = $student->sessions()->create($data + ['session_number' => $next]);

        return response()->json(['session' => new SessionResource($session->load('course'))], 201);
    }

    public function destroy(Request $request, ClassSession $session): JsonResponse
    {
        $this->authorize('delete', $session);
        $session->delete();

        return response()->json(['deleted' => true]);
    }
}
