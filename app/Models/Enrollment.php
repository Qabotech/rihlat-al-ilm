<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student's place in one course: the level they are at in it. */
class Enrollment extends Model
{
    protected $fillable = ['student_id', 'course_id', 'current_level'];

    protected function casts(): array
    {
        return ['current_level' => 'integer', 'course_id' => 'integer', 'student_id' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Sessions held in this course at the current level. */
    public function sessionsAtLevel(): int
    {
        return ClassSession::where('student_id', $this->student_id)->where('course_id', $this->course_id)
            ->where('level', $this->current_level)->count();
    }
}
