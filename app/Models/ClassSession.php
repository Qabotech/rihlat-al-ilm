<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A class session a student attended. Named ClassSession to avoid clashing
 * with PHP/Laravel "session" concepts; the table is still `sessions`.
 */
class ClassSession extends Model
{
    use HasFactory;

    protected $table = 'sessions';

    protected $fillable = ['student_id', 'course_id', 'level', 'session_number', 'held_at', 'notes'];

    protected function casts(): array
    {
        return ['held_at' => 'datetime', 'session_number' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
