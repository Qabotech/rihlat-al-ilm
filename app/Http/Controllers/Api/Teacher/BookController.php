<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\BookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Course;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('manage', Course::class);

        return response()->json(['books' => BookResource::collection(Book::with('course')->orderBy('course_id')->orderBy('level')->get())]);
    }

    public function store(BookRequest $request): JsonResponse
    {
        return response()->json(['book' => new BookResource(Book::create($request->validated())->load('course'))], 201);
    }

    public function update(BookRequest $request, Book $book): JsonResponse
    {
        $book->update($request->validated());

        return response()->json(['book' => new BookResource($book->load('course'))]);
    }

    public function destroy(Book $book): JsonResponse
    {
        $this->authorize('manage', Course::class);
        $book->delete();

        return response()->json(['deleted' => true]);
    }
}
