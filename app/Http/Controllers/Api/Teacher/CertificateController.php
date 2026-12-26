<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\IssueCertificateRequest;
use App\Http\Resources\CertificateResource;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CertificateController extends Controller
{
    public function __construct(private CertificateService $certificates) {}

    public function index(Request $request): JsonResponse
    {
        $ids = Student::visibleTo($request->user())->pluck('id');
        $certs = Certificate::whereIn('student_id', $ids)->with(['student', 'course', 'issuedBy'])->latest('issued_at')->get();

        return response()->json(['certificates' => CertificateResource::collection($certs)]);
    }

    public function store(IssueCertificateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $student = Student::with('user')->findOrFail($data['student_id']);
        $this->authorize('update', $student);

        $certificate = $this->certificates->issue(
            $student,
            Course::findOrFail($data['course_id']),
            (int) $data['level'],
            $data['locale'] ?? null,
            $request->user()
        );

        return response()->json(['certificate' => new CertificateResource($certificate->load('student', 'course', 'issuedBy'))], 201);
    }

    public function download(Request $request, Certificate $certificate)
    {
        $this->authorize('download', $certificate);

        if (! $certificate->pdf_path || ! Storage::disk('certificates')->exists($certificate->pdf_path)) {
            $this->certificates->render($certificate); // regenerate if the file went missing
        }

        return Storage::disk('certificates')->download($certificate->fresh()->pdf_path, "rihlat-al-ilm-certificate-{$certificate->id}.pdf", ['Content-Type' => 'application/pdf']);
    }

    public function destroy(Request $request, Certificate $certificate): JsonResponse
    {
        $this->authorize('delete', $certificate);
        if ($certificate->pdf_path) {
            Storage::disk('certificates')->delete($certificate->pdf_path);
        }
        $certificate->delete();

        return response()->json(['deleted' => true]);
    }
}
