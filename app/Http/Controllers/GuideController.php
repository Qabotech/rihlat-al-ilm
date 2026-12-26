<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * Public help guides: /guide/parent (bilingual AR/EN) and /guide/teacher
 * (English). Self-contained HTML pages in resources/guides, served as-is.
 */
class GuideController extends Controller
{
    public const GUIDES = ['parent', 'teacher'];

    public function show(string $audience): Response
    {
        abort_unless(in_array($audience, self::GUIDES, true), 404);

        return response(File::get(resource_path("guides/{$audience}.html")), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Forgiving aliases: /guides, /Guide/Parents, /guide/teachers, /guides/staff …
     * all 301 to the canonical /guide/parent or /guide/teacher.
     */
    public function alias(string $prefix, ?string $audience = null): RedirectResponse
    {
        $a = rtrim(strtolower((string) $audience), 's/');
        $canonical = match ($a) {
            'teacher', 'staff', 'admin', 'instructor' => 'teacher',
            default => 'parent', // parent, student, family, empty, anything else
        };

        return redirect("/guide/{$canonical}", 301);
    }
}
