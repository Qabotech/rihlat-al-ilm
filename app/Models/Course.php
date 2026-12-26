<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory, HasTranslatedAttributes;

    protected $fillable = [
        'title_en', 'title_ar', 'description_en', 'description_ar',
        'level_min', 'level_max', 'is_available',
    ];

    protected function casts(): array
    {
        return ['is_available' => 'boolean', 'level_min' => 'integer', 'level_max' => 'integer'];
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
}
