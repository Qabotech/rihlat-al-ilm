<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Services\StatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function __invoke(Request $request, StatsService $stats): JsonResponse
    {
        return response()->json($stats->forUser($request->user(), $request->integer('teacher_id') ?: null)
            + ['currency' => config('academy.currency')]);
    }
}
