<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory, HasTranslatedAttributes;

    protected $fillable = [
        'title_en', 'title_ar', 'description_en', 'description_ar',
        'level_min', 'level_max', 'is_available',
    ];

    // teacher_id / source_course_id are set by the server only, never mass-assigned.

    protected function casts(): array
    {
        return ['is_available' => 'boolean', 'level_min' => 'integer', 'level_max' => 'integer', 'teacher_id' => 'integer', 'source_course_id' => 'integer'];
    }

    public function levels(): HasMany
    {
        return $this->hasMany(CourseLevel::class)->orderBy('level_number');
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('is_available', true);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** The academy catalogue: courses with no teacher, managed by the admin. */
    public function scopeCatalogue(Builder $q): Builder
    {
        return $q->whereNull('teacher_id');
    }

    /** The admin sees every course; a teacher only their own. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isAdmin() ? $q : $q->where('teacher_id', $user->id);
    }

    public function isCatalogue(): bool
    {
        return $this->teacher_id === null;
    }
}
