<?php

namespace App\Services;

use App\Support\Timezone;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Issues certificates and renders the branded PDF with dompdf into
 * storage/app/certificates/{id}.pdf. Language defaults to the student's locale.
 */
class CertificateService
{
    public function issue(Student $student, Course $course, int $level, ?string $locale, User $by): Certificate
    {
        $certificate = Certificate::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'level' => $level,
            'locale' => $locale ?: ($student->user?->locale ?? 'ar'),
            'issued_at' => now(),
            'issued_by_teacher_id' => $by->id,
        ]);

        $this->render($certificate);

        return $certificate->fresh();
    }

    public static function number(Certificate $c): string
    {
        return sprintf('RIA-%s-%04d', $c->issued_at->format('Y'), $c->id);
    }

    /** (Re)generate the PDF file and store its path. */
    public function render(Certificate $certificate): string
    {
        $certificate->loadMissing('student.user', 'course', 'issuedBy');
        $locale = $certificate->locale === 'en' ? 'en' : 'ar';
        $rtl = $locale === 'ar';

        // Arabic lines are pre-shaped for dompdf (see ArabicShaper).
        $t = fn (string $key, array $replace = []) => $this->line(__("certificate.{$key}", $replace, $locale), $rtl);

        $level = $certificate->course->levels()->where('level_number', $certificate->level)->first();
        // The issue date as the family sees it: in the parent's time zone,
        // else the issuing teacher's.
        $tz = $certificate->student->user?->timezone;
        $date = Timezone::local($certificate->issued_at, Timezone::isValid($tz) ? $tz : null)->locale($locale)->translatedFormat('j F Y');

        $meta = array_values(array_filter([
            $t('issued_on', ['date' => $date]),
            $certificate->issuedBy ? $t('issued_by', ['name' => $certificate->issuedBy->name]) : null,
            $t('certificate_no', ['number' => self::number($certificate)]),
        ]));

        $html = view('pdf.certificate', [
            'rtl' => $rtl,
            'locale' => $locale,
            'title' => $t('title'),
            'brand' => $t('brand'),
            'tagline' => $t('tagline'),
            'presentedTo' => $t('presented_to'),
            'childName' => $this->line($certificate->student->child_name, $rtl),
            'forCompleting' => $t('for_completing', ['level' => $certificate->level]),
            'courseTitle' => $this->line($certificate->course->translated('title', $locale), $rtl),
            'levelTitle' => $level ? $this->line($level->translated('title', $locale), $rtl) : null,
            // Pieces of the footer line; reversed for RTL because each piece is
            // already in visual order and they are laid out left-to-right.
            'metaParts' => $rtl ? array_reverse($meta) : $meta,
            'termsLine' => $t('terms_line'),
            'domain' => config('academy.domain'),
            'fontRegular' => resource_path('fonts/Cairo-Regular.ttf'),
            'fontBold' => resource_path('fonts/Cairo-Bold.ttf'),
        ])->render();

        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::setOptions([
            'chroot' => base_path(),
            'fontDir' => storage_path('fonts'),
            'fontCache' => storage_path('fonts'),
            'isRemoteEnabled' => false,
            'defaultFont' => 'Cairo',
        ])->loadHTML($html)->setPaper('a4', 'landscape');

        $path = "{$certificate->id}.pdf"; // relative to the "certificates" disk
        Storage::disk('certificates')->put($path, $pdf->output());
        $certificate->update(['pdf_path' => $path]);

        return $path;
    }

    private function line(?string $text, bool $rtl): string
    {
        return $rtl ? ArabicShaper::forPdf((string) $text) : (string) $text;
    }
}
