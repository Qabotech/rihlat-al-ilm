<?php

namespace App\Http\Resources;

use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Certificate */
class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $staff = $request->user()?->isStaff();

        return [
            'id' => $this->id,
            'number' => CertificateService::number($this->resource),
            'student_id' => $this->student_id,
            'child_name' => $this->whenLoaded('student', fn () => $this->student->child_name),
            'course_title' => $this->whenLoaded('course', fn () => $this->course->translated('title')),
            'level' => $this->level,
            'locale' => $this->locale,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'issued_by' => $this->whenLoaded('issuedBy', fn () => $this->issuedBy?->name),
            // Direct authenticated URL (works in a WebView; no popups needed).
            'download_url' => url($staff
                ? "/api/teacher/certificates/{$this->id}/download"
                : "/api/student/certificates/{$this->id}/download"),
        ];
    }
}
