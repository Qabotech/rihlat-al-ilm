<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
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
        return ['is_available' => 'boolean', 'is_required' => 'boolean', 'level' => 'integer'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
