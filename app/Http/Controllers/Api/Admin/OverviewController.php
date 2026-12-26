<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\LegalAcceptance;
use App\Models\User;
use App\Services\LegalService;
use App\Services\StatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Super-admin: academy-wide numbers, all users, and the legal audit trail. */
class OverviewController extends Controller
{
    public function overview(Request $request, StatsService $stats): JsonResponse
    {
        $all = $stats->forUser($request->user());
        unset($all['students']);

        return response()->json($all + [
            'users' => User::selectRaw('role, count(*) as count')->groupBy('role')->pluck('count', 'role'),
            'teachers_active' => User::where('role', 'teacher')->get()->filter->hasActiveTeacherSubscription()->count(),
            'courses' => Course::count(),
            'certificates' => Certificate::count(),
            'unassigned_students' => \App\Models\Student::whereNull('teacher_id')->count(),
            'currency' => config('academy.currency'),
        ]);
    }

    public function users(Request $request, LegalService $legal): JsonResponse
    {
        $users = User::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->input('q').'%')
                ->orWhere('email', 'like', '%'.$request->input('q').'%')))
            ->with('student:id,user_id,child_name,teacher_id')
            ->orderBy('role')->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'locale' => $u->locale,
                'child_name' => $u->student?->child_name,
                'terms_up_to_date' => $legal->isUpToDate($u),
                'created_at' => $u->created_at?->toIso8601String(),
            ]);

        return response()->json(['users' => $users]);
    }

    /** Read-only view of the append-only acceptance log. */
    public function acceptances(Request $request): JsonResponse
    {
        $rows = LegalAcceptance::with('user:id,name,email,role')
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->orderByDesc('accepted_at')->orderByDesc('id')
            ->limit(500)
            ->get()
            ->map(fn (LegalAcceptance $a) => [
                'id' => $a->id,
                'user' => $a->user ? ['id' => $a->user->id, 'name' => $a->user->name, 'email' => $a->user->email, 'role' => $a->user->role] : null,
                'document' => "{$a->document_slug}@{$a->document_version}",
                'locale' => $a->locale,
                'accepted_at' => $a->accepted_at->toIso8601String(),
                'ip_address' => $a->ip_address,
                'user_agent' => $a->user_agent,
            ]);

        return response()->json(['acceptances' => $rows]);
    }
}
