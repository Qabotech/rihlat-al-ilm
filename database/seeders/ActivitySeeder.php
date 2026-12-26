<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Database\Seeder;

/** Sessions, payments and one real certificate PDF. */
class ActivitySeeder extends Seeder
{
    public function run(CertificateService $certificates): void
    {
        $teacher = User::where('email', 'teacher@rihlat-al-ilm.com')->first();

        $notes = [
            'ar' => ['تركيز ومشاركة ممتازة.', 'مراجعة الدرس السابق.'],
            'en' => ['Good focus and participation.', 'Reviewed previous lesson.'],
        ];

        foreach (Student::with('latestSubscription', 'user')->get() as $student) {
            $lang = $student->user->locale === 'en' ? 'en' : 'ar';
            if (! $student->course_id) {
                continue;
            }
            $count = match ($student->subscriptionStatus()) {
                'active' => 6,
                'expired' => 3,
                default => 0,
            };
            for ($i = 1; $i <= $count; $i++) {
                $student->sessions()->create([
                    'course_id' => $student->course_id,
                    'level' => $student->current_level,
                    'session_number' => $i,
                    'held_at' => now()->subWeeks($count - $i + 1)->setTime(16, 0),
                    'notes' => $notes[$lang][$i % 2 ? 0 : 1],
                ]);
            }
        }

        // Payments: confirmed for active/expired, one unconfirmed for the pending family.
        foreach (Student::with('latestSubscription', 'teacher')->get() as $student) {
            $status = $student->subscriptionStatus();
            if ($status === 'pending') {
                $student->payments()->create(['amount' => 300, 'paid_at' => now()->subDays(2), 'note' => 'Bank transfer — awaiting confirmation']);
                continue;
            }
            $student->payments()->create([
                'amount' => $student->latestSubscription->amount,
                'paid_at' => $student->latestSubscription->start_at,
                'confirmed_at' => $student->latestSubscription->start_at,
                'confirmed_by_teacher_id' => $student->teacher_id,
                'note' => 'Quarterly fee',
            ]);
        }

        // One sample certificate (Arabic, matching the student's locale).
        $ahmad = Student::whereHas('user', fn ($q) => $q->where('email', 'parent.ar@rihlat-al-ilm.com'))->first();
        $certificates->issue($ahmad, $ahmad->course, 2, null, $teacher);
    }
}
