<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\CourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Course CRUD with EN + AR fields and an ordered level track. Teachers own their courses. */
class CourseController extends Controller
{
    /** A teacher's own courses; the admin sees all, catalogue first. */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('manage', Course::class);

        $courses = Course::visibleTo($request->user())->with(['levels', 'teacher:id,name'])->withCount('books')
            ->orderByRaw('teacher_id is not null')->orderBy('id')->get();

        return response()->json(['courses' => CourseResource::collection($courses)]);
    }

    /** A teacher's new course is theirs; the admin's goes into the academy catalogue. */
    public function store(CourseRequest $request): JsonResponse
    {
        $this->authorize('manage', Course::class);
        $course = new Course;
        $course->teacher_id = $request->user()->isTeacher() ? $request->user()->id : null;
        $course = DB::transaction(fn () => $this->save($course, $request->validated()));

        return response()->json(['course' => new CourseResource($course)], 201);
    }

    public function update(CourseRequest $request, Course $course): JsonResponse
    {
        $this->authorize('manage', $course);
        $course = DB::transaction(fn () => $this->save($course, $request->validated()));

        return response()->json(['course' => new CourseResource($course)]);
    }

    public function destroy(Course $course): JsonResponse
    {
        $this->authorize('manage', $course);
        $course->delete();

        return response()->json(['deleted' => true]);
    }

    /** Levels are renumbered 1..n in the order submitted. */
    private function save(Course $course, array $data): Course
    {
        $levels = array_values($data['levels']);
        unset($data['levels']);

        $course->fill($data);
        $course->level_min = 1;
        $course->level_max = count($levels);
        $course->save();

        foreach ($levels as $i => $level) {
            $course->levels()->updateOrCreate(
                ['level_number' => $i + 1],
                [
                    'title_en' => $level['title_en'], 'title_ar' => $level['title_ar'],
                    'price' => $level['price'] ?? null, 'min_sessions' => $level['min_sessions'] ?? null,
                ]
            );
        }
        $course->levels()->where('level_number', '>', count($levels))->delete();

        return $course->load(['levels', 'teacher:id,name'])->loadCount('books');
    }
}
