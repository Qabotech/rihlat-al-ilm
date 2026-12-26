<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\LegalAcceptance;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\TestCase;

/** End-to-end checks of the business rules against the seeded demo data. */
class AppFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('certificates');
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $email): User
    {
        $u = User::where('email', $email)->firstOrFail();
        Sanctum::actingAs($u);

        return $u;
    }

    // ---- Terms gate -------------------------------------------------------

    public function test_user_who_never_accepted_is_blocked_by_terms_gate(): void
    {
        $this->as('fresh@rihlat-al-ilm.com');

        $this->getJson('/api/student/dashboard')
            ->assertStatus(409)
            ->assertJsonPath('code', 'terms_outdated')
            ->assertJsonStructure(['outstanding' => ['terms', 'privacy', 'guardian_consent']]);

        // Exempt routes still work.
        $this->getJson('/api/me')->assertOk();
        $this->getJson('/api/legal/terms')->assertOk();
    }

    public function test_partial_acceptance_is_rejected_and_full_acceptance_opens_the_app(): void
    {
        $user = $this->as('fresh@rihlat-al-ilm.com');

        $this->postJson('/api/legal/accept', ['documents' => ['terms', 'privacy']])
            ->assertStatus(422)->assertJsonValidationErrors('guardian_consent');

        $this->withHeader('User-Agent', 'PHPUnit')
            ->postJson('/api/legal/accept', ['documents' => ['terms', 'privacy', 'guardian_consent']])
            ->assertOk()->assertJsonPath('outstanding', []);

        $row = LegalAcceptance::where('user_id', $user->id)->where('document_slug', 'terms')->latest('id')->first();
        $this->assertSame('2025-06-01', $row->document_version);
        $this->assertSame('PHPUnit', $row->user_agent);
        $this->assertNotNull($row->ip_address);

        $this->getJson('/api/student/dashboard')->assertOk();
    }

    public function test_outdated_version_requires_reacceptance_of_that_document_only(): void
    {
        $this->as('outdated@rihlat-al-ilm.com');

        $res = $this->getJson('/api/student/dashboard')->assertStatus(409);
        $this->assertSame(['terms'], array_keys($res->json('outstanding')));
        $this->assertSame('2025-01-15', $res->json('outstanding.terms.accepted'));

        $this->postJson('/api/legal/accept', ['documents' => ['terms']])->assertOk();
        $this->getJson('/api/student/dashboard')->assertOk();
    }

    public function test_staff_are_gated_too_but_never_asked_for_guardian_consent(): void
    {
        $teacher = User::factory()->teacher()->create();
        $teacher->teacherProfile()->create(['subscription_status' => 'active']);
        Sanctum::actingAs($teacher);

        $res = $this->getJson('/api/teacher/students')->assertStatus(409);
        $this->assertEqualsCanonicalizing(['terms', 'privacy'], array_keys($res->json('outstanding')));

        $this->postJson('/api/legal/accept', ['documents' => ['terms', 'privacy', 'guardian_consent']])
            ->assertStatus(422);
    }

    public function test_scheduled_version_shows_banner_without_blocking_and_can_be_accepted_early(): void
    {
        foreach (['en', 'ar'] as $locale) {
            \App\Models\LegalDocument::create([
                'slug' => 'privacy', 'version' => 'next', 'locale' => $locale, 'title' => 'Privacy Policy',
                'published_at' => now()->addMonth(), 'body_path_or_text' => '# Next privacy policy',
            ]);
        }
        $this->as('parent.ar@rihlat-al-ilm.com');

        $this->getJson('/api/student/dashboard')->assertOk();                  // not blocked
        $this->getJson('/api/me')->assertJsonPath('legal.upcoming.privacy.version', 'next');

        $this->postJson('/api/legal/accept', ['documents' => ['privacy'], 'upcoming' => true])->assertOk()
            ->assertJsonPath('upcoming', []);

        // Once it takes effect the user is already covered.
        $this->travel(32)->days();
        $this->getJson('/api/student/dashboard')->assertOk();
    }

    public function test_acceptances_are_append_only(): void
    {
        $row = LegalAcceptance::first();
        $this->expectException(LogicException::class);
        $row->update(['document_version' => 'tampered']);
    }

    // ---- Registration -----------------------------------------------------

    public function test_register_rejects_missing_consents_in_users_locale(): void
    {
        $this->withHeader('X-Locale', 'ar')->postJson('/api/auth/register', [
            'name' => 'Test', 'email' => 'new@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'locale' => 'ar', 'child_name' => 'Ali', 'child_dob' => '2016-01-01', 'teacher_code' => 'YUSUF7',
            'terms_accepted' => true, 'privacy_accepted' => true, // guardian_consent missing
        ])->assertStatus(422)
            ->assertJsonValidationErrors('guardian_consent')
            ->assertJsonPath('errors.guardian_consent.0', __('validation.custom.guardian_consent.accepted', [], 'ar'));
    }

    public function test_register_records_all_three_acceptances_and_starts_pending(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Test', 'email' => 'new@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'locale' => 'en', 'child_name' => 'Ali', 'child_dob' => '2016-01-01', 'device_name' => 'test',
            'teacher_code' => ' yusuf-7 ', // typed loosely: case, spaces and dashes are ignored
            'terms_accepted' => true, 'privacy_accepted' => true, 'guardian_consent' => true,
        ])->assertCreated()->assertJsonStructure(['token']);

        // Linked to the teacher who owns the code, and that teacher is notified.
        $teacher = User::where('email', 'teacher@rihlat-al-ilm.com')->first();
        $this->assertSame($teacher->id, User::where('email', 'new@example.com')->first()->student->teacher_id);
        $note = $teacher->unreadNotifications()->first();
        $this->assertSame('family_joined', $note->data['kind']);
        $this->assertSame('Ali', $note->data['child_name']);

        $user = User::where('email', 'new@example.com')->first();
        $this->assertEqualsCanonicalizing(
            ['terms', 'privacy', 'guardian_consent'],
            LegalAcceptance::where('user_id', $user->id)->pluck('document_slug')->all()
        );
        $this->assertSame('pending', $user->student->subscriptionStatus());
    }

    // ---- Subscriptions ----------------------------------------------------

    public function test_pending_student_gets_403_with_localized_message(): void
    {
        $this->as('parent.en@rihlat-al-ilm.com');
        $this->getJson('/api/student/dashboard')
            ->assertStatus(403)->assertJsonPath('code', 'subscription_pending')
            ->assertJsonPath('message', __('messages.subscription_pending', [], 'en'));
    }

    public function test_active_arabic_student_sees_dashboard_in_arabic(): void
    {
        $this->as('parent.ar@rihlat-al-ilm.com');
        $res = $this->getJson('/api/student/dashboard')->assertOk()->assertHeader('Content-Language', 'ar');
        $this->assertSame('تلاوة القرآن الكريم', $res->json('course.title'));
        $this->assertSame('current', $res->json('level_track.2.state'));
        $this->assertSame(6, $res->json('sessions.total'));
    }

    public function test_expired_teacher_is_locked(): void
    {
        $this->as('expired.teacher@rihlat-al-ilm.com');
        $this->getJson('/api/teacher/students')->assertStatus(403)->assertJsonPath('code', 'teacher_subscription_inactive');
    }

    // ---- Isolation & roles ------------------------------------------------

    public function test_teacher_sees_only_own_students(): void
    {
        $teacher = $this->as('teacher@rihlat-al-ilm.com');
        $ids = collect($this->getJson('/api/teacher/students')->assertOk()->json('students'))->pluck('teacher_id')->unique();
        $this->assertEquals([$teacher->id], $ids->values()->all());

        $other = Student::where('child_name', 'Layla')->first();
        $this->getJson("/api/teacher/students/{$other->id}")->assertStatus(403);
        $this->postJson("/api/teacher/students/{$other->id}/payments", ['amount' => 10, 'paid_at' => now()->toDateTimeString()])->assertStatus(403);
    }

    public function test_teacher_cannot_reassign_students_but_admin_can(): void
    {
        $student = Student::where('child_name', 'Adam')->first();
        $expired = User::where('email', 'expired.teacher@rihlat-al-ilm.com')->first();

        $this->as('teacher@rihlat-al-ilm.com');
        $this->patchJson("/api/teacher/students/{$student->id}", ['teacher_id' => $expired->id])->assertStatus(422);

        $this->as('admin@rihlat-al-ilm.com');
        $this->patchJson("/api/teacher/students/{$student->id}", ['teacher_id' => $expired->id])->assertOk();
        $this->assertSame($expired->id, $student->fresh()->teacher_id);
    }

    public function test_admin_sees_everything_and_manages_teacher_subscriptions(): void
    {
        $this->as('admin@rihlat-al-ilm.com');
        $this->assertCount(Student::count(), $this->getJson('/api/teacher/students')->assertOk()->json('students'));
        $this->getJson('/api/admin/overview')->assertOk();
        $this->getJson('/api/admin/legal-acceptances')->assertOk();

        $expired = User::where('email', 'expired.teacher@rihlat-al-ilm.com')->first();
        $this->patchJson("/api/admin/teachers/{$expired->id}/subscription", [
            'subscription_status' => 'active', 'subscription_expires_at' => now()->addYear()->toDateString(),
        ])->assertOk()->assertJsonPath('teacher.subscription_status', 'active');
    }

    public function test_teacher_and_student_cannot_reach_admin_routes(): void
    {
        $this->as('teacher@rihlat-al-ilm.com');
        $this->getJson('/api/admin/overview')->assertStatus(403);
        $this->as('parent.ar@rihlat-al-ilm.com');
        $this->getJson('/api/teacher/students')->assertStatus(403);
    }

    // ---- Payments & certificates -----------------------------------------

    public function test_confirming_payment_activates_subscription(): void
    {
        $this->as('teacher@rihlat-al-ilm.com');
        $payment = Payment::whereNull('confirmed_at')->first();

        $this->postJson("/api/teacher/payments/{$payment->id}/confirm", ['months' => 3])
            ->assertOk()->assertJsonPath('subscription.status', 'active');

        $this->as('parent.en@rihlat-al-ilm.com');
        $this->getJson('/api/student/dashboard')->assertOk();
    }

    public function test_certificate_issue_and_download(): void
    {
        $this->as('teacher@rihlat-al-ilm.com');
        $student = Student::where('child_name', 'Adam')->first();
        $res = $this->postJson('/api/teacher/certificates', ['student_id' => $student->id, 'course_id' => $student->course_id, 'level' => 1])
            ->assertCreated()->assertJsonPath('certificate.locale', 'en');

        $cert = Certificate::find($res->json('certificate.id'));
        Storage::disk('certificates')->assertExists($cert->pdf_path);

        $this->as('parent.ar@rihlat-al-ilm.com');
        $own = Certificate::where('student_id', Student::where('child_name', 'أحمد')->value('id'))->first();
        $this->get("/api/student/certificates/{$own->id}/download")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        // Not their child's certificate:
        $this->getJson("/api/student/certificates/{$cert->id}/download")->assertStatus(403);
    }

    // ---- Locale -----------------------------------------------------------

    public function test_staff_panel_follows_the_teachers_saved_language(): void
    {
        $teacher = User::where('email', 'teacher@rihlat-al-ilm.com')->first();
        $teacher->update(['locale' => 'ar']);
        Sanctum::actingAs($teacher);

        $this->postJson('/api/teacher/courses', [])->assertStatus(422)->assertHeader('Content-Language', 'ar')
            ->assertJsonPath('errors.title_en.0', 'حقل العنوان بالإنجليزية مطلوب.');
        $this->getJson('/api/teacher/lookups')->assertOk()->assertJsonPath('courses.0.title', 'تلاوة القرآن الكريم');

        // Switching to English is saved on the account and applies straight away.
        $this->patchJson('/api/me/locale', ['locale' => 'en'])->assertOk()->assertJsonPath('locale', 'en');
        $this->assertSame('en', $teacher->fresh()->locale);
        Sanctum::actingAs($teacher->fresh());
        $this->postJson('/api/teacher/courses', [])->assertStatus(422)->assertHeader('Content-Language', 'en')
            ->assertJsonPath('errors.title_en.0', 'The title en field is required.');
    }

    public function test_admin_can_create_an_arabic_speaking_teacher(): void
    {
        $this->as('admin@rihlat-al-ilm.com');
        $this->postJson('/api/admin/teachers', [
            'name' => 'Ustadh Khalid', 'email' => 'khalid@example.com', 'password' => 'password123',
            'locale' => 'ar', 'subscription_status' => 'active',
        ])->assertCreated();
        $this->assertSame('ar', User::where('email', 'khalid@example.com')->value('locale'));
    }

    public function test_locale_switch_persists_on_user(): void
    {
        $user = $this->as('parent.ar@rihlat-al-ilm.com');
        $this->patchJson('/api/me/locale', ['locale' => 'en'])->assertOk()->assertJsonPath('locale', 'en');
        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_admin_edits_a_teacher_account_and_resets_the_password(): void
    {
        $teacher = User::where('email', 'teacher@rihlat-al-ilm.com')->first();
        $teacher->createToken('phone');
        $this->as('admin@rihlat-al-ilm.com');

        // Blank password keeps the old one.
        $this->patchJson("/api/admin/teachers/{$teacher->id}", ['name' => 'Ustadh Yusuf Ali', 'email' => 'yusuf@example.com', 'locale' => 'en', 'password' => null])
            ->assertOk()->assertJsonPath('teacher.name', 'Ustadh Yusuf Ali')->assertJsonPath('teacher.locale', 'en');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $teacher->fresh()->password));
        $this->assertSame(1, $teacher->tokens()->count());

        // A new password is stored hashed and signs the teacher out of every device.
        $this->patchJson("/api/admin/teachers/{$teacher->id}", ['name' => 'Ustadh Yusuf Ali', 'email' => 'yusuf@example.com', 'locale' => 'en', 'password' => 'NewSecret123'])->assertOk();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewSecret123', $teacher->fresh()->password));
        $this->assertSame(0, $teacher->tokens()->count());

        // Email must stay unique.
        $this->patchJson("/api/admin/teachers/{$teacher->id}", ['name' => 'X', 'email' => 'admin@rihlat-al-ilm.com', 'locale' => 'ar'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_admin_deletes_a_teacher_and_their_students_become_unassigned(): void
    {
        $teacher = User::where('email', 'teacher@rihlat-al-ilm.com')->first();
        $studentIds = Student::where('teacher_id', $teacher->id)->pluck('id');
        $this->assertNotEmpty($studentIds);
        $this->as('admin@rihlat-al-ilm.com');

        $this->deleteJson("/api/admin/teachers/{$teacher->id}")->assertOk()->assertJsonPath('unassigned_students', $studentIds->count());
        $this->assertNull(User::find($teacher->id));
        $this->assertSame($studentIds->count(), Student::whereIn('id', $studentIds)->whereNull('teacher_id')->count());

        // Only teacher accounts can be deleted here.
        $admin = User::where('email', 'admin@rihlat-al-ilm.com')->first();
        $this->deleteJson("/api/admin/teachers/{$admin->id}")->assertNotFound();
    }

    public function test_teachers_cannot_manage_teacher_accounts(): void
    {
        $other = User::where('email', 'expired.teacher@rihlat-al-ilm.com')->first();
        $this->as('teacher@rihlat-al-ilm.com');
        $this->postJson('/api/admin/teachers', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password123', 'subscription_status' => 'active'])->assertForbidden();
        $this->patchJson("/api/admin/teachers/{$other->id}", ['name' => 'X', 'email' => 'x@example.com', 'locale' => 'ar'])->assertForbidden();
        $this->deleteJson("/api/admin/teachers/{$other->id}")->assertForbidden();
    }

    // ---- Teacher codes & notifications -------------------------------------

    private function registerPayload(array $over = []): array
    {
        return array_merge([
            'name' => 'Test', 'email' => 'new@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'locale' => 'ar', 'child_name' => 'Ali', 'child_dob' => '2016-01-01', 'teacher_code' => 'YUSUF7',
            'terms_accepted' => true, 'privacy_accepted' => true, 'guardian_consent' => true,
        ], $over);
    }

    public function test_register_requires_a_valid_teacher_code(): void
    {
        $this->withHeader('X-Locale', 'ar')->postJson('/api/auth/register', $this->registerPayload(['teacher_code' => 'NOPE99']))
            ->assertStatus(422)->assertJsonPath('errors.teacher_code.0', __('messages.teacher_code_invalid', [], 'ar'));
        $this->postJson('/api/auth/register', $this->registerPayload(['teacher_code' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('teacher_code');
        $this->assertNull(User::where('email', 'new@example.com')->first());
    }

    public function test_code_lookup_shows_the_teacher_name(): void
    {
        $this->getJson('/api/teacher-code/yusuf7')->assertOk()->assertJsonPath('teacher.name', 'Ustadh Yusuf')->assertJsonPath('code', 'YUSUF7');
        $this->getJson('/api/teacher-code/ZZZZZZ')->assertNotFound();
    }

    public function test_parent_without_teacher_links_by_code_and_teacher_is_notified(): void
    {
        $parent = User::factory()->create(['email' => 'unlinked@example.com', 'locale' => 'en']);
        $student = $parent->student()->create(['child_name' => 'Zaid', 'current_level' => 1]);
        $student->subscriptions()->create(['status' => 'pending', 'amount' => 0]);
        app(\App\Services\LegalService::class)->recordAcceptance($parent, ['terms', 'privacy', 'guardian_consent'], request());
        Sanctum::actingAs($parent);

        $this->getJson('/api/me')->assertJsonPath('student.has_teacher', false);
        $this->postJson('/api/student/link-teacher', ['teacher_code' => 'MARYM3'])->assertOk()->assertJsonPath('teacher_name', 'Ustadha Maryam');
        $maryam = User::where('email', 'expired.teacher@rihlat-al-ilm.com')->first();
        $this->assertSame($maryam->id, $student->fresh()->teacher_id);
        $this->assertSame(1, $maryam->unreadNotifications()->count());

        // Already linked: only the admin can change the teacher.
        $this->postJson('/api/student/link-teacher', ['teacher_code' => 'YUSUF7'])->assertStatus(409);
        $this->assertSame($maryam->id, $student->fresh()->teacher_id);
    }

    public function test_teacher_sees_and_reads_notifications(): void
    {
        $this->postJson('/api/auth/register', $this->registerPayload(['device_name' => 't']))->assertCreated();
        $this->as('teacher@rihlat-al-ilm.com');

        $res = $this->getJson('/api/teacher/notifications')->assertOk()->assertJsonPath('unread', 1)
            ->assertJsonPath('notifications.0.data.child_name', 'Ali');
        $id = $res->json('notifications.0.id');
        $this->postJson('/api/teacher/notifications/read', ['id' => $id])->assertOk()->assertJsonPath('unread', 0);

        // Other teachers don't get it.
        $this->as('expired.teacher@rihlat-al-ilm.com');
        $this->assertSame(0, User::where('email', 'expired.teacher@rihlat-al-ilm.com')->first()->notifications()->count());
    }

    public function test_teacher_gets_code_and_regenerating_retires_the_old_one(): void
    {
        $this->as('teacher@rihlat-al-ilm.com');
        $this->getJson('/api/me')->assertJsonPath('teacher.code', 'YUSUF7');
        $this->getJson('/api/teacher/code')->assertOk()->assertJsonPath('code', 'YUSUF7')
            ->assertJsonPath('join_url', rtrim(config('app.url'), '/').'/register?teacher=YUSUF7');

        $new = $this->postJson('/api/teacher/code/regenerate')->assertOk()->json('code');
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $new);
        $this->getJson('/api/teacher-code/YUSUF7')->assertNotFound();
        $this->getJson("/api/teacher-code/{$new}")->assertOk();
    }

    public function test_new_teachers_get_a_code_automatically(): void
    {
        $this->as('admin@rihlat-al-ilm.com');
        $res = $this->postJson('/api/admin/teachers', ['name' => 'New T', 'email' => 'nt@example.com', 'password' => 'password123', 'subscription_status' => 'active'])
            ->assertCreated();
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $res->json('teacher.code'));
    }

    public function test_teacher_can_give_a_book_a_link_that_parents_see(): void
    {
        $this->as('teacher@rihlat-al-ilm.com');
        $base = ['title_en' => 'Linked book', 'title_ar' => 'كتاب برابط', 'is_available' => true, 'is_required' => false];

        $this->postJson('/api/teacher/books', $base + ['link_url' => 'javascript:alert(1)'])->assertStatus(422)->assertJsonValidationErrors('link_url');

        $id = $this->postJson('/api/teacher/books', $base + ['link_url' => 'https://example.com/book.pdf'])
            ->assertCreated()->assertJsonPath('book.link_url', 'https://example.com/book.pdf')->json('book.id');

        $this->as('parent.ar@rihlat-al-ilm.com');
        $library = collect($this->getJson('/api/student/books')->assertOk()->json('library'));
        $this->assertSame('https://example.com/book.pdf', $library->firstWhere('id', $id)['link_url']);

        $this->as('teacher@rihlat-al-ilm.com');
        $this->putJson("/api/teacher/books/{$id}", $base + ['link_url' => null])->assertOk()->assertJsonPath('book.link_url', null);
    }

    public function test_teachers_only_see_and_manage_their_own_courses_and_books(): void
    {
        $yusuf = User::where('email', 'teacher@rihlat-al-ilm.com')->first();
        $maryam = User::where('email', 'expired.teacher@rihlat-al-ilm.com')->first();
        $maryamCourse = \App\Models\Course::where('teacher_id', $maryam->id)->first();
        $catalogueCourse = \App\Models\Course::catalogue()->first();
        $catalogueBook = \App\Models\Book::catalogue()->first();

        $this->as('teacher@rihlat-al-ilm.com');
        $courses = collect($this->getJson('/api/teacher/courses')->assertOk()->json('courses'));
        $this->assertCount(2, $courses);
        $this->assertTrue($courses->every(fn ($c) => $c['teacher_id'] === $yusuf->id));
        $this->assertTrue(collect($this->getJson('/api/teacher/books')->json('books'))->every(fn ($b) => $b['teacher_id'] === $yusuf->id));
        $this->assertSame($courses->pluck('id')->sort()->values()->all(), collect($this->getJson('/api/teacher/lookups')->json('courses'))->pluck('id')->sort()->values()->all());

        $course = ['title_en' => 'X', 'title_ar' => 'س', 'is_available' => true, 'levels' => [['title_en' => 'L1', 'title_ar' => 'م1']]];
        $this->putJson("/api/teacher/courses/{$maryamCourse->id}", $course)->assertForbidden();
        $this->putJson("/api/teacher/courses/{$catalogueCourse->id}", $course)->assertForbidden();
        $this->deleteJson("/api/teacher/courses/{$catalogueCourse->id}")->assertForbidden();
        $this->deleteJson("/api/teacher/books/{$catalogueBook->id}")->assertForbidden();

        $mine = $this->postJson('/api/teacher/courses', $course)->assertCreated()->assertJsonPath('course.teacher_id', $yusuf->id)->json('course.id');
        $book = ['title_en' => 'B', 'title_ar' => 'ك', 'is_available' => true, 'is_required' => false];
        $this->postJson('/api/teacher/books', $book + ['course_id' => $catalogueCourse->id])->assertStatus(422)->assertJsonValidationErrors('course_id');
        $this->postJson('/api/teacher/books', $book + ['course_id' => $mine])->assertCreated()->assertJsonPath('book.teacher_id', $yusuf->id);

        // Lessons and certificates only use the teacher's own courses.
        $ahmad = Student::where('child_name', 'أحمد')->first();
        $this->postJson("/api/teacher/students/{$ahmad->id}/sessions", ['course_id' => $maryamCourse->id, 'held_at' => now()->toDateTimeString()])
            ->assertStatus(422)->assertJsonValidationErrors('course_id');
    }

    public function test_academy_catalogue_is_recommended_and_teachers_add_their_own_copy(): void
    {
        $this->as('admin@rihlat-al-ilm.com');
        $new = $this->postJson('/api/teacher/courses', ['title_en' => 'Hadith', 'title_ar' => 'الحديث', 'is_available' => true,
            'levels' => [['title_en' => 'Forty Hadith', 'title_ar' => 'الأربعون'], ['title_en' => 'Riyad', 'title_ar' => 'رياض الصالحين']]])
            ->assertCreated()->assertJsonPath('course.teacher_id', null)->json('course.id');
        $this->postJson('/api/teacher/books', ['title_en' => 'Forty Hadith', 'title_ar' => 'الأربعون النووية', 'course_id' => $new, 'is_available' => true, 'is_required' => true])
            ->assertCreated()->assertJsonPath('book.teacher_id', null);
        $this->getJson('/api/teacher/catalogue')->assertForbidden();

        $yusuf = $this->as('teacher@rihlat-al-ilm.com');
        $rec = $this->getJson('/api/teacher/catalogue')->assertOk();
        $this->assertEqualsCanonicalizing(['Islamic Studies', 'Hadith'], collect($rec->json('courses'))->pluck('title_en')->all());
        $this->assertContains('Manners of the Muslim Child', collect($rec->json('books'))->pluck('title_en'));

        $copy = $this->postJson("/api/teacher/catalogue/courses/{$new}")->assertCreated()
            ->assertJsonPath('course.teacher_id', $yusuf->id)->assertJsonPath('course.source_course_id', $new)
            ->assertJsonPath('course.books_count', 1)->assertJsonCount(2, 'course.levels')->json('course.id');
        $this->postJson("/api/teacher/catalogue/courses/{$new}")->assertCreated()->assertJsonPath('course.id', $copy); // no duplicate

        $rec = $this->getJson('/api/teacher/catalogue');
        $this->assertNotContains('Hadith', collect($rec->json('courses'))->pluck('title_en'));
        $this->assertNotContains('Forty Hadith', collect($rec->json('books'))->pluck('title_en'));

        // Their copy is theirs to change; the catalogue stays as it was.
        $this->putJson("/api/teacher/courses/{$copy}", ['title_en' => 'Hadith (Yusuf)', 'title_ar' => 'الحديث', 'is_available' => true, 'levels' => [['title_en' => 'A', 'title_ar' => 'أ']]])->assertOk();
        $this->assertSame('Hadith', \App\Models\Course::find($new)->title_en);

        $manners = \App\Models\Book::catalogue()->where('title_en', 'Manners of the Muslim Child')->first();
        $this->postJson("/api/teacher/catalogue/books/{$manners->id}")->assertCreated()->assertJsonPath('book.teacher_id', $yusuf->id)->assertJsonPath('book.course_id', null);
        $mine = \App\Models\Course::where('teacher_id', $yusuf->id)->first();
        $this->postJson("/api/teacher/catalogue/courses/{$mine->id}")->assertNotFound(); // only catalogue items

        // Parents see their teacher's courses and books.
        $this->as('parent.ar@rihlat-al-ilm.com');
        $this->assertContains('Hadith (Yusuf)', collect($this->getJson('/api/student/courses')->json('courses'))->pluck('title_en'));
        $this->assertNotContains('Islamic Studies', collect($this->getJson('/api/student/courses')->json('courses'))->pluck('title_en'));
        $books = $this->getJson('/api/student/books')->json();
        $this->assertTrue(collect($books['required'])->merge($books['library'])->every(fn ($b) => $b['teacher_id'] === $yusuf->id));
    }

    public function test_deleting_a_teacher_hands_their_courses_to_the_academy_hidden(): void
    {
        $maryam = User::where('email', 'expired.teacher@rihlat-al-ilm.com')->first();
        $ids = \App\Models\Course::where('teacher_id', $maryam->id)->pluck('id');
        $this->as('admin@rihlat-al-ilm.com');
        $this->deleteJson("/api/admin/teachers/{$maryam->id}")->assertOk();
        $this->assertTrue(\App\Models\Course::whereIn('id', $ids)->get()->every(fn ($c) => $c->teacher_id === null && ! $c->is_available));
    }

    public function test_existing_students_on_catalogue_courses_move_to_their_teachers_copy(): void
    {
        $catalogueQuran = \App\Models\Course::catalogue()->orderBy('id')->first();
        $ahmad = Student::where('child_name', 'أحمد')->first();
        // Simulate data from before ownership: Ahmad, his lessons and certificate on the catalogue course.
        $ahmad->update(['course_id' => $catalogueQuran->id]);
        $ahmad->sessions()->update(['course_id' => $catalogueQuran->id]);
        $ahmad->certificates()->update(['course_id' => $catalogueQuran->id]);

        $this->artisan('catalogue:assign-existing')->assertSuccessful();
        $this->artisan('catalogue:assign-existing')->assertSuccessful(); // safe to repeat

        $ahmad->refresh();
        $own = \App\Models\Course::find($ahmad->course_id);
        $this->assertSame($ahmad->teacher_id, $own->teacher_id);
        $this->assertSame($catalogueQuran->id, $own->source_course_id);
        $this->assertSame(1, \App\Models\Course::where('teacher_id', $ahmad->teacher_id)->where('source_course_id', $catalogueQuran->id)->count());
        $this->assertTrue($ahmad->sessions()->get()->every(fn ($s) => $s->course_id === $own->id));
        $this->assertTrue($ahmad->certificates()->get()->every(fn ($c) => $c->course_id === $own->id));
    }

    public function test_times_follow_the_device_time_zone_and_are_stored_in_utc(): void
    {
        $teacher = $this->as('teacher@rihlat-al-ilm.com');
        $ahmad = Student::where('child_name', 'أحمد')->first();

        // 18:30 typed on a device in Berlin (UTC+1 in December) is 17:30 UTC.
        $this->withHeader('X-Timezone', 'Europe/Berlin')
            ->postJson("/api/teacher/students/{$ahmad->id}/sessions", ['course_id' => $ahmad->course_id, 'held_at' => '2025-12-20T18:30'])
            ->assertCreated()->assertJsonPath('session.held_at', '2025-12-20T17:30:00+00:00');
        $this->assertSame('Europe/Berlin', $teacher->fresh()->timezone);

        // A time that already carries an offset is kept as that instant.
        $this->withHeader('X-Timezone', 'Asia/Tokyo')
            ->postJson("/api/teacher/students/{$ahmad->id}/payments", ['amount' => 50, 'paid_at' => '2025-12-21T09:00:00+03:00'])
            ->assertCreated()->assertJsonPath('payment.paid_at', '2025-12-21T06:00:00+00:00');
        $this->assertSame('Asia/Tokyo', $teacher->fresh()->timezone);

        // Unknown zones are ignored; the saved one stays.
        $this->withHeader('X-Timezone', 'Mars/Olympus')->getJson('/api/me')->assertOk()->assertJsonPath('user.timezone', 'Asia/Tokyo');
    }

    public function test_certificate_date_uses_the_parents_time_zone(): void
    {
        $ahmad = Student::where('child_name', 'أحمد')->with('user')->first();
        $ahmad->user->forceFill(['timezone' => 'Pacific/Auckland'])->save();
        $cert = $ahmad->certificates()->first();
        $cert->update(['issued_at' => '2025-12-31 12:00:00']); // already 1 January in Auckland
        $this->assertSame('1 January 2026', \App\Support\Timezone::local($cert->fresh()->issued_at, 'Pacific/Auckland')->format('j F Y'));
    }

    public function test_each_course_level_has_a_price_and_minimum_sessions(): void
    {
        $this->as('teacher@rihlat-al-ilm.com');
        $course = $this->postJson('/api/teacher/courses', ['title_en' => 'Tajweed', 'title_ar' => 'التجويد', 'is_available' => true, 'levels' => [
            ['title_en' => 'Basics', 'title_ar' => 'الأساسيات', 'price' => 45.5, 'min_sessions' => 8],
            ['title_en' => 'Advanced', 'title_ar' => 'متقدم', 'price' => null, 'min_sessions' => null],
        ]])->assertCreated();
        $course->assertJsonPath('course.levels.0.price', 45.5)->assertJsonPath('course.levels.0.min_sessions', 8)
            ->assertJsonPath('course.levels.1.price', null);

        $this->postJson('/api/teacher/courses', ['title_en' => 'X', 'title_ar' => 'س', 'levels' => [['title_en' => 'A', 'title_ar' => 'أ', 'price' => -1, 'min_sessions' => 'lots']]])
            ->assertStatus(422)->assertJsonValidationErrors(['levels.0.price', 'levels.0.min_sessions']);
    }

    public function test_teacher_sets_a_level_per_course_and_minimum_sessions_guard_moving_up(): void
    {
        $yusuf = $this->as('teacher@rihlat-al-ilm.com');
        $adam = Student::where('child_name', 'Adam')->first(); // Arabic, level 1, no sessions yet
        $arabic = $adam->course;
        $quran = \App\Models\Course::where('teacher_id', $yusuf->id)->where('title_en', 'Quran Recitation')->first();
        $needed = $arabic->levels()->where('level_number', 1)->value('min_sessions');

        // Add a second course at its own level.
        $res = $this->postJson("/api/teacher/students/{$adam->id}/enrollments", ['course_id' => $quran->id, 'current_level' => 2])->assertOk();
        $this->assertCount(2, $res->json('enrollments'));
        $q = collect($res->json('enrollments'))->firstWhere('course_id', $quran->id);
        $this->assertSame(2, $q['current_level']);
        $this->assertFalse($q['is_main']);
        $this->assertEquals($quran->levels()->where('level_number', 2)->value('price'), $q['price']);
        $this->postJson("/api/teacher/students/{$adam->id}/enrollments", ['course_id' => $quran->id, 'current_level' => 99])->assertStatus(422);

        // Moving up in Arabic before its minimum sessions is refused unless confirmed.
        $this->postJson("/api/teacher/students/{$adam->id}/enrollments", ['course_id' => $arabic->id, 'current_level' => 2])
            ->assertStatus(422)->assertJsonPath('code', 'min_sessions_not_met')->assertJsonPath('needed', $needed)->assertJsonPath('done', 0);

        for ($i = 0; $i < $needed; $i++) {
            $this->postJson("/api/teacher/students/{$adam->id}/sessions", ['course_id' => $arabic->id, 'held_at' => now()->subDays($i + 1)->toDateTimeString()])
                ->assertCreated()->assertJsonPath('session.level', 1);
        }
        $this->postJson("/api/teacher/students/{$adam->id}/enrollments", ['course_id' => $arabic->id, 'current_level' => 2])->assertOk();
        $this->assertSame(2, $adam->fresh()->current_level); // main course stays in step

        // At level 2 the count starts again; the teacher may still move up by confirming.
        $this->postJson("/api/teacher/students/{$adam->id}/enrollments", ['course_id' => $arabic->id, 'current_level' => 3])->assertStatus(422);
        $this->postJson("/api/teacher/students/{$adam->id}/enrollments", ['course_id' => $arabic->id, 'current_level' => 3, 'override' => true])->assertOk();

        // Another teacher's course can't be added.
        $maryamCourse = \App\Models\Course::where('teacher_id', '!=', $yusuf->id)->whereNotNull('teacher_id')->first();
        $this->postJson("/api/teacher/students/{$adam->id}/enrollments", ['course_id' => $maryamCourse->id, 'current_level' => 1])->assertStatus(422);

        // Removing the main course makes the next one main.
        $main = \App\Models\Enrollment::where('student_id', $adam->id)->where('course_id', $arabic->id)->first();
        $this->deleteJson("/api/teacher/students/{$adam->id}/enrollments/{$main->id}")->assertOk()->assertJsonPath('course_id', $quran->id);
        $this->assertSame(2, $adam->fresh()->current_level);

    }

    public function test_parent_sees_their_childs_courses_levels_and_prices(): void
    {
        $this->as('parent.ar@rihlat-al-ilm.com');
        $enrollments = collect($this->getJson('/api/student/courses')->assertOk()->json('enrollments'));
        $this->assertCount(2, $enrollments); // Ahmad: Quran (main) and Arabic
        $quran = $enrollments->firstWhere('is_main', true);
        $this->assertSame(3, $quran['current_level']);
        $this->assertNotNull($quran['price']);
        $this->assertNotNull($quran['min_sessions']);
        $this->assertIsInt($quran['sessions_at_level']);
    }

    public function test_teacher_changes_their_password_and_other_devices_are_signed_out(): void
    {
        $teacher = User::where('email', 'teacher@rihlat-al-ilm.com')->first();
        $phone = $teacher->createToken('phone');
        $tablet = $teacher->createToken('tablet');

        // Signed in on the phone (bearer token).
        $this->withToken($phone->plainTextToken)->putJson('/api/me/password', ['current_password' => 'wrong', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->withToken($phone->plainTextToken)->putJson('/api/me/password', ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $this->withToken($phone->plainTextToken)->putJson('/api/me/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $this->withToken($phone->plainTextToken)->putJson('/api/me/password', ['current_password' => 'password', 'password' => 'NewSecret123', 'password_confirmation' => 'Different123'])
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $this->withToken($phone->plainTextToken)->putJson('/api/me/password', ['current_password' => 'password', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'])->assertOk();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewSecret123', $teacher->fresh()->password));
        $ids = $teacher->tokens()->pluck('id');
        $this->assertTrue($ids->contains($phone->accessToken->id));    // this device stays signed in
        $this->assertFalse($ids->contains($tablet->accessToken->id));  // others are signed out
    }

    public function test_changing_password_needs_to_be_signed_in(): void
    {
        $this->putJson('/api/me/password', ['current_password' => 'password', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'])->assertUnauthorized();
    }
}
