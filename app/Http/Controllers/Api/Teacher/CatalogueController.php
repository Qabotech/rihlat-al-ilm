<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Http\Resources\CourseResource;
use App\Models\Book;
use App\Models\Course;
use App\Services\CatalogueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Courses and books the academy recommends to a teacher, and adding them. */
class CatalogueController extends Controller
{
    public function __construct(private CatalogueService $catalogue) {}

    public function index(Request $request): JsonResponse
    {
        $teacher = $request->user();

        return response()->json([
            'courses' => CourseResource::collection($this->catalogue->recommendedCourses($teacher)),
            'books' => BookResource::collection($this->catalogue->recommendedBooks($teacher)),
        ]);
    }

    public function addCourse(Request $request, Course $course): JsonResponse
    {
        abort_unless($course->isCatalogue() && $course->is_available, 404);
        $mine = $this->catalogue->addCourse($course, $request->user());

        return response()->json([
            'course' => new CourseResource($mine->load('levels')->loadCount('books')),
            'message' => __('messages.catalogue_course_added', ['title' => $mine->translated('title')]),
        ], 201);
    }

    public function addBook(Request $request, Book $book): JsonResponse
    {
        abort_unless($book->teacher_id === null && $book->is_available, 404);
        $mine = $this->catalogue->addBook($book, $request->user());

        return response()->json([
            'book' => new BookResource($mine->load('course')),
            'message' => __('messages.catalogue_book_added', ['title' => $mine->translated('title')]),
        ], 201);
    }
}
