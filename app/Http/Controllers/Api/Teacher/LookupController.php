<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Small option lists for staff forms (courses, and teachers for the admin). */
class LookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'courses' => Course::with('levels:id,course_id,level_number,title_en')->orderBy('id')
                ->get(['id', 'title_en', 'title_ar', 'level_max'])
                ->map(fn ($c) => ['id' => $c->id, 'title' => $c->title_en, 'level_max' => $c->level_max, 'levels' => $c->levels]),
            'teachers' => $request->user()->isAdmin()
                ? User::where('role', User::ROLE_TEACHER)->orderBy('name')->get(['id', 'name'])
                : [],
            'currency' => config('academy.currency'),
            'default_months' => config('academy.default_subscription_months'),
        ]);
    }
}
