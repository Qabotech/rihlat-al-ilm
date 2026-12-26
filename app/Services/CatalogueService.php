<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The academy catalogue (courses and books with no teacher) is recommended
 * to every teacher. Adding an item gives the teacher their own copy, which
 * they can then change freely without affecting the catalogue or others.
 */
class CatalogueService
{
    /** Catalogue courses the teacher has not added yet. */
    public function recommendedCourses(User $teacher): Collection
    {
        $added = Course::where('teacher_id', $teacher->id)->whereNotNull('source_course_id')->pluck('source_course_id');

        return Course::catalogue()->available()->whereNotIn('id', $added)
            ->with('levels')->withCount('books')->orderBy('id')->get();
    }

    /** Catalogue books the teacher has not added yet. */
    public function recommendedBooks(User $teacher): Collection
    {
        $added = Book::where('teacher_id', $teacher->id)->whereNotNull('source_book_id')->pluck('source_book_id');

        return Book::catalogue()->where('is_available', true)->whereNotIn('id', $added)
            ->with('course')->orderBy('course_id')->orderBy('level')->get();
    }

    /** Copy a catalogue course, its level track and its catalogue books. */
    public function addCourse(Course $source, User $teacher): Course
    {
        $existing = Course::where('teacher_id', $teacher->id)->where('source_course_id', $source->id)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($source, $teacher) {
            $course = $source->replicate(['teacher_id', 'source_course_id']);
            $course->teacher_id = $teacher->id;
            $course->source_course_id = $source->id;
            $course->save();

            foreach ($source->levels as $level) {
                $course->levels()->create($level->only(['level_number', 'title_en', 'title_ar', 'price', 'min_sessions']));
            }

            Book::catalogue()->where('course_id', $source->id)->get()
                ->each(fn (Book $book) => $this->addBook($book, $teacher, $course));

            return $course;
        });
    }

    /**
     * Copy a catalogue book. It is attached to the teacher's own copy of the
     * book's course when they have one, otherwise to their general library.
     */
    public function addBook(Book $source, User $teacher, ?Course $course = null): Book
    {
        $existing = Book::where('teacher_id', $teacher->id)->where('source_book_id', $source->id)->first();
        if ($existing) {
            return $existing;
        }

        $course ??= $source->course_id
            ? Course::where('teacher_id', $teacher->id)->where('source_course_id', $source->course_id)->first()
            : null;

        $book = $source->replicate(['teacher_id', 'source_book_id', 'course_id']);
        $book->teacher_id = $teacher->id;
        $book->source_book_id = $source->id;
        $book->course_id = $course?->id;
        $book->save();

        return $book;
    }
}
