<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

/**
 * A published version of a legal document in one locale. Bodies live as
 * Markdown under resources/legal/{locale}/{slug}.md (or archived versions under
 * resources/legal/{locale}/archive/); `body_path_or_text` is either such a
 * relative path or inline Markdown.
 */
class LegalDocument extends Model
{
    use HasFactory;

    public const SLUGS = ['terms', 'privacy'];

    protected $fillable = ['slug', 'version', 'locale', 'title', 'summary_of_changes', 'published_at', 'body_path_or_text'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** Raw Markdown body. */
    public function markdown(): string
    {
        $ref = $this->body_path_or_text;
        $path = resource_path('legal/'.ltrim($ref, '/'));

        if (str_ends_with($ref, '.md') && File::exists($path)) {
            return File::get($path);
        }

        return $ref;
    }

    /** Fully qualified version tag, e.g. "terms@2025-01-15". */
    public function tag(): string
    {
        return "{$this->slug}@{$this->version}";
    }
}
