<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ConfirmPaymentRequest;
use App\Http\Requests\Teacher\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SubscriptionResource;
use App\Models\Payment;
use App\Models\Student;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** All payments for visible students + per-student and aggregate totals. */
    public function index(Request $request): JsonResponse
    {
        $ids = Student::visibleTo($request->user())->pluck('id');
        $payments = Payment::whereIn('student_id', $ids)->with(['student', 'confirmedBy'])->latest('paid_at')->get();
        $confirmed = $payments->filter->isConfirmed();

        return response()->json([
            'payments' => PaymentResource::collection($payments),
            'per_student' => $confirmed->groupBy('student_id')->map(fn ($g) => [
                'student_id' => $g->first()->student_id,
                'child_name' => $g->first()->student->child_name,
                'total' => round((float) $g->sum('amount'), 2),
                'count' => $g->count(),
            ])->values(),
            'aggregate' => [
                'confirmed_total' => round((float) $confirmed->sum('amount'), 2),
                'unconfirmed_total' => round((float) $payments->reject->isConfirmed()->sum('amount'), 2),
                'count' => $payments->count(),
            ],
            'currency' => config('academy.currency'),
            'default_months' => config('academy.default_subscription_months'),
        ]);
    }

    public function store(StorePaymentRequest $request, Student $student): JsonResponse
    {
        $payment = $this->payments->record($student, $request->validated(), $request->user());

        return response()->json([
            'payment' => new PaymentResource($payment->load('student', 'confirmedBy')),
            'subscription' => new SubscriptionResource($student->fresh()->latestSubscription),
        ], 201);
    }

    /** Confirm → student's subscription flips to active with start/end dates. */
    public function confirm(ConfirmPaymentRequest $request, Payment $payment): JsonResponse
    {
        $this->authorize('confirm', $payment);
        $subscription = $this->payments->confirm($payment, $request->user(), $request->integer('months'));

        return response()->json([
            'payment' => new PaymentResource($payment->fresh(['student', 'confirmedBy'])),
            'subscription' => new SubscriptionResource($subscription),
        ]);
    }
}
