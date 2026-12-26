<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\BookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Book CRUD. Teachers own their books; the admin's books form the academy catalogue. */
class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('manage', Book::class);

        $books = Book::visibleTo($request->user())->with(['course', 'teacher:id,name'])
            ->orderByRaw('teacher_id is not null')->orderBy('course_id')->orderBy('level')->get();

        return response()->json(['books' => BookResource::collection($books)]);
    }

    public function store(BookRequest $request): JsonResponse
    {
        $this->authorize('manage', Book::class);
        $book = new Book($request->validated());
        $book->teacher_id = $request->user()->isTeacher() ? $request->user()->id : null;
        $this->checkCourse($book);
        $book->save();

        return response()->json(['book' => new BookResource($book->load(['course', 'teacher:id,name']))], 201);
    }

    public function update(BookRequest $request, Book $book): JsonResponse
    {
        $this->authorize('manage', $book);
        $book->fill($request->validated());
        $this->checkCourse($book);
        $book->save();

        return response()->json(['book' => new BookResource($book->load(['course', 'teacher:id,name']))]);
    }

    public function destroy(Book $book): JsonResponse
    {
        $this->authorize('manage', $book);
        $book->delete();

        return response()->json(['deleted' => true]);
    }

    /** A book can only belong to a course with the same owner (a teacher's own, or the catalogue). */
    private function checkCourse(Book $book): void
    {
        if ($book->course_id && Course::whereKey($book->course_id)->value('teacher_id') !== $book->teacher_id) {
            throw ValidationException::withMessages(['course_id' => __('messages.course_not_yours')]);
        }
    }
}
