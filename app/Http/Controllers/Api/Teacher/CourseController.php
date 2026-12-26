<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\CourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Course catalogue CRUD with EN + AR fields and an ordered level track. */
class CourseController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('manage', Course::class);

        return response()->json([
            'courses' => CourseResource::collection(Course::with('levels')->withCount('books')->orderBy('id')->get()),
        ]);
    }

    public function store(CourseRequest $request): JsonResponse
    {
        $course = DB::transaction(fn () => $this->save(new Course, $request->validated()));

        return response()->json(['course' => new CourseResource($course)], 201);
    }

    public function update(CourseRequest $request, Course $course): JsonResponse
    {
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
                ['title_en' => $level['title_en'], 'title_ar' => $level['title_ar']]
            );
        }
        $course->levels()->where('level_number', '>', count($levels))->delete();

        return $course->load('levels')->loadCount('books');
    }
}
