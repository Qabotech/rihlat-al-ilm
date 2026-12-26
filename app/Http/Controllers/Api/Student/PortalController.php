<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Http\Resources\CertificateResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SessionResource;
use App\Http\Resources\SubscriptionResource;
use App\Models\Book;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Parent/guardian portal. Every route sits behind auth + terms +
 * EnsureStudentSubscribed, which puts the Student on the request.
 */
class PortalController extends Controller
{
    private function student(Request $request): Student
    {
        return $request->attributes->get('student');
    }

    public function dashboard(Request $request): JsonResponse
    {
        $student = $this->student($request)->load(['course.levels', 'latestSubscription', 'teacher:id,name']);
        $sessions = $student->sessions()->with('course')->get();

        return response()->json([
            'child_name' => $student->child_name,
            'teacher_name' => $student->teacher?->name,
            'current_level' => $student->current_level,
            'course' => $student->course ? new CourseResource($student->course) : null,
            // Stepper data: completed < current_level = current < upcoming.
            'level_track' => $student->course?->levels->map(fn ($l) => [
                'level_number' => $l->level_number,
                'title' => $l->translated('title'),
                'state' => $l->level_number < $student->current_level ? 'completed'
                    : ($l->level_number === $student->current_level ? 'current' : 'upcoming'),
            ])->values() ?? [],
            'sessions' => [
                'total' => $sessions->count(),
                'per_course' => $sessions->groupBy('course_id')->map(fn ($g) => [
                    'course_id' => $g->first()->course_id,
                    'course_title' => $g->first()->course->translated('title'),
                    'count' => $g->count(),
                ])->values(),
                'list' => SessionResource::collection($sessions),
            ],
            'subscription' => $student->latestSubscription ? new SubscriptionResource($student->latestSubscription) : null,
        ]);
    }

    public function courses(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $courses = $this->ownedByTeacher(Course::available(), $student)->with('levels')->orderBy('id')->get();

        return response()->json([
            'enrolled_course_id' => $student->course_id,
            'currency' => config('academy.currency'),
            // Each course the child takes, with their level, its price and session progress.
            'enrollments' => EnrollmentResource::collection($student->enrollments()->with('course.levels')->get()->each->setRelation('student', $student)),
            'courses' => CourseResource::collection($courses),
        ]);
    }

    public function books(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $available = $this->ownedByTeacher(Book::where('is_available', true), $student)->with('course')->orderBy('level')->get();

        $required = $available->filter(fn (Book $b) => $b->is_required
            && $student->course_id && $b->course_id === $student->course_id
            && ($b->level === null || $b->level <= $student->current_level));

        return response()->json([
            'required' => BookResource::collection($required->values()),
            'library' => BookResource::collection($available->diff($required)->values()),
        ]);
    }

    public function certificates(Request $request): JsonResponse
    {
        $certs = $this->student($request)->certificates()->with(['course', 'issuedBy'])->get();

        return response()->json(['certificates' => CertificateResource::collection($certs)]);
    }

    /** Streams the PDF. Direct authenticated URL, so it works inside a WebView. */
    public function downloadCertificate(Request $request, Certificate $certificate): StreamedResponse|JsonResponse
    {
        $this->authorize('download', $certificate);

        if (! $certificate->pdf_path || ! Storage::disk('certificates')->exists($certificate->pdf_path)) {
            return response()->json(['code' => 'certificate_missing', 'message' => __('messages.certificate_missing')], 404);
        }

        return Storage::disk('certificates')->download(
            $certificate->pdf_path,
            "rihlat-al-ilm-certificate-{$certificate->id}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    /** Payment history (confirmation screen shows the Terms line). */
    public function payments(Request $request): JsonResponse
    {
        $student = $this->student($request);

        return response()->json([
            'payments' => PaymentResource::collection($student->payments()->with('confirmedBy')->get()),
            'total_paid' => $student->totalPaid(),
            'currency' => config('academy.currency'),
        ]);
    }

    /** A child sees their teacher's courses and books; with no teacher yet, the academy catalogue. */
    private function ownedByTeacher($query, Student $student)
    {
        return $student->teacher_id ? $query->where('teacher_id', $student->teacher_id) : $query->whereNull('teacher_id');
    }
}
