<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\LegalAcceptance;
use App\Models\User;
use App\Services\CatalogueService;
use Illuminate\Database\Seeder;

/**
 * Demo accounts (password for all: "password").
 *
 *   admin@rihlat-al-ilm.com           super-admin, sees & controls everything, English panel
 *   teacher@rihlat-al-ilm.com         teacher, ACTIVE subscription, Arabic panel, join code YUSUF7
 *   expired.teacher@rihlat-al-ilm.com teacher, EXPIRED subscription (locked), join code MARYM3
 *   parent.ar@rihlat-al-ilm.com       parent, ACTIVE subscription, Arabic
 *   parent.en@rihlat-al-ilm.com       parent, PENDING subscription, English
 *   fresh@rihlat-al-ilm.com           parent, active, has NEVER accepted terms
 *   outdated@rihlat-al-ilm.com        parent, active, accepted an OLDER terms version
 *   unlinked@rihlat-al-ilm.com        parent, pending, NO teacher yet (enters a teacher code)
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // The academy catalogue from CourseSeeder (no teacher).
        $catalogue = Course::catalogue()->orderBy('id')->get();

        $admin = User::factory()->admin()->create(['name' => 'Academy Admin', 'email' => 'admin@rihlat-al-ilm.com', 'locale' => 'en']);

        $teacher = User::factory()->teacher()->create(['name' => 'Ustadh Yusuf', 'email' => 'teacher@rihlat-al-ilm.com', 'locale' => 'ar']);
        $teacher->teacherProfile()->create(['code' => 'YUSUF7', 'subscription_status' => 'active', 'subscription_expires_at' => now()->addYear()]);

        $expired = User::factory()->teacher()->create(['name' => 'Ustadha Maryam', 'email' => 'expired.teacher@rihlat-al-ilm.com', 'locale' => 'en']);
        $expired->teacherProfile()->create(['code' => 'MARYM3', 'subscription_status' => 'expired', 'subscription_expires_at' => now()->subMonth()]);

        // Each teacher has their own courses, added from the catalogue (with
        // its books). Yusuf leaves Islamic Studies and the general-library book
        // unadded, so the academy still recommends them to him.
        $courses = app(CatalogueService::class);
        $quran = $courses->addCourse($catalogue[0], $teacher);
        $arabic = $courses->addCourse($catalogue[1], $teacher);
        $maryamQuran = $courses->addCourse($catalogue[0], $expired);

        $current = ['terms' => '2025-06-01', 'privacy' => '2025-06-01', 'guardian_consent' => '2025-06-01'];

        $this->accept($admin, ['terms' => $current['terms'], 'privacy' => $current['privacy']], now()->subMonths(3));
        $this->accept($teacher, ['terms' => $current['terms'], 'privacy' => $current['privacy']], now()->subMonths(3));
        $this->accept($expired, ['terms' => $current['terms'], 'privacy' => $current['privacy']], now()->subMonths(5));

        // 1) Active, Arabic.
        $p1 = User::factory()->create(['name' => 'أم أحمد', 'email' => 'parent.ar@rihlat-al-ilm.com', 'locale' => 'ar']);
        $s1 = $p1->student()->create(['teacher_id' => $teacher->id, 'course_id' => $quran->id, 'child_name' => 'أحمد', 'child_dob' => '2016-04-12', 'current_level' => 3]);
        // Ahmad also takes Arabic, at his own level there.
        $s1->enrollments()->create(['course_id' => $arabic->id, 'current_level' => 2]);
        $s1->subscriptions()->create(['status' => 'active', 'start_at' => now()->subMonth(), 'end_at' => now()->addMonths(2), 'amount' => 300]);
        $this->accept($p1, $current, now()->subMonth());

        // 2) Pending, English.
        $p2 = User::factory()->create(['name' => 'Sarah Johnson', 'email' => 'parent.en@rihlat-al-ilm.com', 'locale' => 'en']);
        $s2 = $p2->student()->create(['teacher_id' => $teacher->id, 'course_id' => $arabic->id, 'child_name' => 'Adam', 'child_dob' => '2017-09-03', 'current_level' => 1]);
        $s2->subscriptions()->create(['status' => 'pending', 'amount' => 0]);
        $this->accept($p2, $current, now()->subDays(5));

        // 3) Never accepted anything → must hit AcceptTerms on first login.
        $p3 = User::factory()->create(['name' => 'Fresh Parent', 'email' => 'fresh@rihlat-al-ilm.com', 'locale' => 'en']);
        $s3 = $p3->student()->create(['teacher_id' => $teacher->id, 'course_id' => $quran->id, 'child_name' => 'Yasmin', 'child_dob' => '2015-01-20', 'current_level' => 2]);
        $s3->subscriptions()->create(['status' => 'active', 'start_at' => now()->subDays(10), 'end_at' => now()->addMonths(3), 'amount' => 300]);

        // 4) Accepted terms@2025-01-15 (old) → must re-accept terms only.
        $p4 = User::factory()->create(['name' => 'أبو خالد', 'email' => 'outdated@rihlat-al-ilm.com', 'locale' => 'ar']);
        $s4 = $p4->student()->create(['teacher_id' => $teacher->id, 'course_id' => $arabic->id, 'child_name' => 'خالد', 'child_dob' => '2014-06-30', 'current_level' => 2]);
        $s4->subscriptions()->create(['status' => 'active', 'start_at' => now()->subMonths(2), 'end_at' => now()->addMonth(), 'amount' => 450]);
        $this->accept($p4, ['terms' => '2025-01-15', 'privacy' => $current['privacy'], 'guardian_consent' => $current['guardian_consent']], now()->subMonths(8));

        // A student of the expired teacher, to prove teacher isolation.
        $p5 = User::factory()->create(['name' => 'Omar Ali', 'email' => 'parent.other@rihlat-al-ilm.com', 'locale' => 'en']);
        $s5 = $p5->student()->create(['teacher_id' => $expired->id, 'course_id' => $maryamQuran->id, 'child_name' => 'Layla', 'child_dob' => '2016-11-11', 'current_level' => 1]);
        $s5->subscriptions()->create(['status' => 'expired', 'start_at' => now()->subMonths(6), 'end_at' => now()->subMonths(3), 'amount' => 300]);
        $this->accept($p5, $current, now()->subMonths(6));

        // A parent whose child has no teacher yet: on the waiting screen they
        // enter (or scan) a teacher code, e.g. YUSUF7, to link and notify them.
        $p6 = User::factory()->create(['name' => 'Nadia Karim', 'email' => 'unlinked@rihlat-al-ilm.com', 'locale' => 'en']);
        $s6 = $p6->student()->create(['child_name' => 'Zaid', 'child_dob' => '2017-02-14', 'current_level' => 1]);
        $s6->subscriptions()->create(['status' => 'pending', 'amount' => 0]);
        $this->accept($p6, $current, now()->subDays(3));
    }

    /** Seed acceptance rows (append-only model; IP/UA marked as seed data). */
    private function accept(User $user, array $versions, $at): void
    {
        foreach ($versions as $slug => $version) {
            LegalAcceptance::create([
                'user_id' => $user->id,
                'document_slug' => $slug,
                'document_version' => $version,
                'locale' => $user->effectiveLocale(),
                'accepted_at' => $at,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'seeder',
            ]);
        }
    }
}
