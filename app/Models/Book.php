<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Book extends Model
{
    use HasFactory, HasTranslatedAttributes;

    protected $fillable = [
        'title_en', 'title_ar', 'author_en', 'author_ar', 'level',
        'course_id', 'cover_url', 'link_url', 'is_available', 'is_required',
    ];

    protected function casts(): array
    {
        return ['is_available' => 'boolean', 'is_required' => 'boolean', 'level' => 'integer', 'course_id' => 'integer', 'teacher_id' => 'integer', 'source_book_id' => 'integer'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** The academy catalogue: books with no teacher, managed by the admin. */
    public function scopeCatalogue(Builder $q): Builder
    {
        return $q->whereNull('teacher_id');
    }

    /** The admin sees every book; a teacher only their own. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isAdmin() ? $q : $q->where('teacher_id', $user->id);
    }
}
