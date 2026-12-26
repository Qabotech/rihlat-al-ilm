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
            // Titles resolved for the viewer's language (Arabic or English).
            'courses' => Course::visibleTo($request->user())->with(['levels', 'teacher:id,name'])->orderByRaw('teacher_id is not null')->orderBy('id')->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'title' => $c->translated('title'),
                    // Owner, so the admin can tell teachers' copies of a course apart.
                    'teacher_id' => $c->teacher_id,
                    'owner' => $c->teacher?->name,
                    'label' => $request->user()->isAdmin() && $c->teacher
                        ? $c->translated('title').' — '.$c->teacher->name
                        : $c->translated('title'),
                    'level_max' => $c->level_max,
                    'levels' => $c->levels->map(fn ($l) => [
                        'id' => $l->id, 'level_number' => $l->level_number, 'title' => $l->translated('title'),
                        'price' => $l->price !== null ? (float) $l->price : null, 'min_sessions' => $l->min_sessions,
                    ]),
                ]),
            'teachers' => $request->user()->isAdmin()
                ? User::where('role', User::ROLE_TEACHER)->orderBy('name')->get(['id', 'name'])
                : [],
            'currency' => config('academy.currency'),
            'default_months' => config('academy.default_subscription_months'),
        ]);
    }
}
