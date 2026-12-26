<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Recording and confirming payments; confirmation activates the subscription. */
class PaymentService
{
    public function record(Student $student, array $data, User $by): Payment
    {
        return DB::transaction(function () use ($student, $data, $by) {
            $payment = $student->payments()->create([
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'],
                'note' => $data['note'] ?? null,
            ]);

            if (! empty($data['confirm'])) {
                $this->confirm($payment, $by, (int) $data['months']);
            }

            return $payment->fresh(['confirmedBy']);
        });
    }

    /**
     * Confirm a payment and flip the student's subscription to active.
     * An already-active subscription is extended from its current end date;
     * otherwise a new period starts now.
     */
    public function confirm(Payment $payment, User $by, int $months): Subscription
    {
        return DB::transaction(function () use ($payment, $by, $months) {
            if (! $payment->isConfirmed()) {
                $payment->update(['confirmed_at' => now(), 'confirmed_by_teacher_id' => $by->id]);
            }

            $student = $payment->student()->with('latestSubscription')->first();
            $current = $student->latestSubscription;

            if ($current && $current->isActive()) {
                $current->update([
                    'end_at' => Carbon::parse($current->end_at ?? now())->addMonths($months),
                    'amount' => (float) $current->amount + (float) $payment->amount,
                ]);

                return $current->fresh();
            }

            // Close any stale pending/expired row and open a fresh active period.
            if ($current && $current->status === 'pending') {
                $current->update([
                    'status' => 'active',
                    'start_at' => now(),
                    'end_at' => now()->addMonths($months),
                    'amount' => $payment->amount,
                ]);

                return $current->fresh();
            }
            $current?->update(['status' => 'expired']);

            return $student->subscriptions()->create([
                'status' => 'active',
                'start_at' => now(),
                'end_at' => now()->addMonths($months),
                'amount' => $payment->amount,
            ]);
        });
    }
}
