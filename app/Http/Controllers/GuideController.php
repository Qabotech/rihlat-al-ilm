<?php

namespace App\Http\Controllers;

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
}
