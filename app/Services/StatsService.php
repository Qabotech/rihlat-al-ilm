<?php

namespace App\Services;

use App\Support\Timezone;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;

/** Per-student and aggregate figures, always scoped through Student::visibleTo. */
class StatsService
{
    public function forUser(User $viewer, ?int $teacherId = null): array
    {
        $students = Student::query()
            ->visibleTo($viewer)
            ->when($viewer->isAdmin() && $teacherId, fn ($q) => $q->where('teacher_id', $teacherId))
            ->with(['latestSubscription', 'course', 'teacher:id,name'])
            ->withCount('sessions')
            ->withSum(['payments as paid_total' => fn ($q) => $q->whereNotNull('confirmed_at')], 'amount')
            ->orderBy('child_name')
            ->get();

        $ids = $students->pluck('id');
        $status = $students->countBy(fn (Student $s) => $s->subscriptionStatus());

        return [
            'totals' => [
                'students' => $students->count(),
                'active' => $status->get('active', 0),
                'pending' => $status->get('pending', 0),
                'expired' => $status->get('expired', 0),
                'revenue' => round((float) Payment::whereIn('student_id', $ids)->whereNotNull('confirmed_at')->sum('amount'), 2),
                'unconfirmed' => round((float) Payment::whereIn('student_id', $ids)->whereNull('confirmed_at')->sum('amount'), 2),
                'sessions' => (int) $students->sum('sessions_count'),
            ],
            'level_distribution' => $students->countBy('current_level')->sortKeys()
                ->map(fn ($count, $level) => ['level' => (int) $level, 'count' => $count])->values(),
            'revenue_by_month' => Payment::whereIn('student_id', $ids)->whereNotNull('confirmed_at')
                // Months are counted in the viewer's time zone.
                ->where('paid_at', '>=', now(Timezone::current())->subMonths(11)->startOfMonth()->utc())
                ->get(['amount', 'paid_at'])
                ->groupBy(fn ($p) => Timezone::local($p->paid_at)->format('Y-m'))
                ->map(fn ($g, $month) => ['month' => $month, 'amount' => round((float) $g->sum('amount'), 2)])
                ->sortKeys()->values(),
            'students' => $students->map(fn (Student $s) => [
                'id' => $s->id,
                'child_name' => $s->child_name,
                'teacher' => $s->teacher?->name,
                'course' => $s->course?->translated('title'),
                'current_level' => $s->current_level,
                'sessions' => $s->sessions_count,
                'paid' => round((float) $s->paid_total, 2),
                'status' => $s->subscriptionStatus(),
            ])->values(),
        ];
    }
}
