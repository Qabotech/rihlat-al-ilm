<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseLevel extends Model
{
    use HasFactory, HasTranslatedAttributes;

    protected $fillable = ['course_id', 'level_number', 'title_en', 'title_ar', 'price', 'min_sessions'];

    protected function casts(): array
    {
        return ['level_number' => 'integer', 'price' => 'decimal:2', 'min_sessions' => 'integer'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
