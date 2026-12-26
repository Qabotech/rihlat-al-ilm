<?php

/*
|--------------------------------------------------------------------------
| Legal documents registry
|--------------------------------------------------------------------------
| Source of truth for document versions. Bodies are Markdown files under
| resources/legal/{locale}/. To publish a new version:
|   1. copy the current file to resources/legal/{locale}/archive/{slug}-{old}.md
|      and point the old entry's paths at the archive copy;
|   2. edit resources/legal/{locale}/{slug}.md;
|   3. append a new entry below with a new `version` + `published_at`;
|   4. run `php artisan legal:sync`.
| Every user whose latest acceptance is not the current version is then sent
| to the AcceptTerms screen by the EnsureTermsAccepted middleware.
*/

return [

    'documents' => [
        'terms' => [
            'title' => ['en' => 'Terms of Service', 'ar' => 'شروط الاستخدام'],
            'versions' => [
                [
                    'version' => '2025-01-15',
                    'published_at' => '2025-01-15 00:00:00',
                    'paths' => ['en' => 'en/archive/terms-2025-01-15.md', 'ar' => 'ar/archive/terms-2025-01-15.md'],
                    'changes' => ['en' => 'Initial version.', 'ar' => 'الإصدار الأول.'],
                ],
                [
                    'version' => '2025-06-01',
                    'published_at' => '2025-06-01 00:00:00',
                    'paths' => ['en' => 'en/terms.md', 'ar' => 'ar/terms.md'],
                    'changes' => [
                        'en' => 'Clarified subscription confirmation and expiry, added teacher subscriptions, certificates, minimum age 18 and governing law.',
                        'ar' => 'توضيح تأكيد الاشتراك وانتهائه، وإضافة اشتراكات المعلمين والشهادات والحد الأدنى للعمر 18 عامًا والقانون الحاكم.',
                    ],
                ],
            ],
        ],

        'privacy' => [
            'title' => ['en' => 'Privacy Policy', 'ar' => 'سياسة الخصوصية'],
            'versions' => [
                [
                    'version' => '2025-06-01',
                    'published_at' => '2025-06-01 00:00:00',
                    'paths' => ['en' => 'en/privacy.md', 'ar' => 'ar/privacy.md'],
                    'changes' => ['en' => 'Initial version.', 'ar' => 'الإصدار الأول.'],
                ],
            ],
        ],
    ],

    // The separate parent/guardian data-processing consent (students only).
    // Bump this when the consent wording in lang/*/legal.php changes.
    'guardian_consent' => [
        'version' => '2025-06-01',
    ],

    // Minimum age of the account holder (stated in the Privacy Policy).
    'minimum_account_holder_age' => 18,
];
