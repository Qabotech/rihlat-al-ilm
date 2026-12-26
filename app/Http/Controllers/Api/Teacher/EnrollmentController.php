<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\EnrollmentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Rules\CourseForTeacher;
use App\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The courses a student takes and their level in each. */
class EnrollmentController extends Controller
{
    public function __construct(private EnrollmentService $enrollments) {}

    /** Add a course for the student, or set their level in one. */
    public function store(Request $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id', new CourseForTeacher($request->user())],
            'current_level' => ['required', 'integer', 'min:1', 'max:100'],
            'override' => ['boolean'],
        ]);

        $this->enrollments->set($student, Course::findOrFail($data['course_id']), $data['current_level'], (bool) ($data['override'] ?? false));

        return $this->list($student);
    }

    public function main(Student $student, Enrollment $enrollment): JsonResponse
    {
        $this->authorize('update', $student);
        abort_unless($enrollment->student_id === $student->id, 404);
        $this->enrollments->makeMain($student, $enrollment);

        return $this->list($student);
    }

    public function destroy(Student $student, Enrollment $enrollment): JsonResponse
    {
        $this->authorize('update', $student);
        abort_unless($enrollment->student_id === $student->id, 404);
        $this->enrollments->remove($student, $enrollment);

        return $this->list($student);
    }

    private function list(Student $student): JsonResponse
    {
        $student->refresh();

        return response()->json([
            'enrollments' => EnrollmentResource::collection($student->enrollments()->with('course.levels')->get()->each->setRelation('student', $student)),
            'course_id' => $student->course_id,
            'current_level' => $student->current_level,
        ]);
    }
}
