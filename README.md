# Rihlat Al-Ilm · رحلة العلم

**"Journey of Knowledge"**: a course-progress tracker for the Rihlat Al-Ilm academy
(**rihlat-al-ilm.com**). Parents sign in for their child and follow the child's
level, sessions, books, certificates and subscription. Teachers manage their
own students. The academy admin sees and controls everything.

> EN: *Follow your child's journey, step by step*
> AR: *تابع رحلة طفلك خطوة بخطوة*

| Role | Who | UI language | Sees |
|---|---|---|---|
| `student` | parent / legal guardian acting for one child | **Arabic (RTL) + English** | only their own child |
| `teacher` | course instructor | Arabic / English (own choice) | only students where `students.teacher_id = me` |
| `admin` | academy super-admin | Arabic / English (own choice) | **everything**: all teachers, families, payments, certificates, the legal audit log; **creates, edits and deletes teacher accounts** (with a one-time login-details card and password reset) and switches their subscriptions on and off |

> In the original brief the instructor role was called "admin". It is now
> **teacher**, and **admin** is a new super-admin role above it.

---

## 1. Stack

* **Laravel 11** (PHP 8.2+): Eloquent models, Form Requests, Policies, middleware, migrations, seeders and factories
* **Laravel Sanctum**: cookie-based SPA auth, plus bearer tokens for the native WebView wrapper
* **barryvdh/laravel-dompdf**: real, downloadable certificate PDFs
* **Vue 3** (`<script setup>`) + **Vite** + **Vue Router** + **Pinia** + **vue-i18n** + **Tailwind CSS**
* **SQLite** for development. The migrations use only portable column types, so the same schema runs on MySQL and PostgreSQL.
* Fonts are self-hosted in `public/fonts` (Cairo for Arabic, Inter for English; no CDN)
* The visual style is adapted from the ULI site (Qabotech/ULI): deep forest-green hero surfaces, gold `#f3b603` headings and pill buttons, large rounded cards, circular icon badges, and a green footer. The same palette is used in the certificate PDF.

## 2. Setup

Requirements: PHP 8.2+ with `pdo_sqlite`, `mbstring` and `dom` (`gd` is only needed if you add images to the PDF), plus Composer and Node 18+.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # also publishes legal docs and generates a sample certificate PDF
npm install
npm run build                     # production SPA served by Laravel from public/build
php artisan serve                 # http://localhost:8000
```

Development with hot reload: run `npm run dev` in a second terminal while `php artisan serve` is running.

Tests (in-memory SQLite): `php artisan test`. There are 19 feature tests covering the terms gate,
re-acceptance, scheduled versions, append-only records, server-side consents,
subscription gating, teacher isolation, admin powers, payments, certificates
and locale handling.

### Default credentials (password for all: `password`)

| Email | What it demonstrates |
|---|---|
| `admin@rihlat-al-ilm.com` | Super-admin: overview, teachers, all users, legal audit, and every teacher page across all students, panel in **English** |
| `teacher@rihlat-al-ilm.com` | Teacher with an **active** subscription, owns 4 students, panel in **Arabic**, join code **`YUSUF7`** |
| `expired.teacher@rihlat-al-ilm.com` | Teacher with an **expired** subscription, sees the **locked** screen (join code `MARYM3`) |
| `unlinked@rihlat-al-ilm.com` | Parent, **pending**, **no teacher yet**: the waiting screen asks for a teacher code |
| `parent.ar@rihlat-al-ilm.com` | Parent, **active**, **Arabic** (RTL), with sessions, a payment and a certificate PDF |
| `parent.en@rihlat-al-ilm.com` | Parent, **pending** subscription, **English**, sees the pending screen (an unconfirmed payment is waiting) |
| `fresh@rihlat-al-ilm.com` | Has **never accepted** any document, so the gate asks for terms + privacy + guardian consent |
| `outdated@rihlat-al-ilm.com` | Accepted the **older** `terms@2025-01-15`, so only the Terms must be re-accepted |
| `parent.other@rihlat-al-ilm.com` | Child of the *expired* teacher. `teacher@…` can never see this child (isolation) |

### Manual walkthrough

1. Sign in as `parent.ar@…`. The UI is Arabic and right-to-left, the level stepper reads right to left, and **English** in the header switches to LTR. Sign out and back in: the choice persists, because it is saved in `users.locale`.
2. Certificates → **Download PDF** streams a branded PDF in the child's language.
3. Sign in as `parent.en@…`: you see the pending screen. Then, as `teacher@…`, go to Payments → **Confirm** the pending payment. The subscription becomes active, and the parent can now open the dashboard.
4. Sign in as `fresh@…` or `outdated@…`: you land on AcceptTerms. Each document needs its own tick, and the acceptance shows up in Admin → Legal audit with IP address and user agent.
5. Sign in as `expired.teacher@…`: the panel is locked. As `admin@…`, go to Teachers → Subscription → Active, and the panel unlocks.
6. As `teacher@…`, try `/teacher/students/<Layla's id>`: you get 403 (isolation). As `admin@…`, the same page opens and you can reassign the teacher.

## 3. Folder structure

```
app/
  Console/Commands/LegalSync.php        php artisan legal:sync
  Http/Controllers/Api/
    AuthController.php                  register, login (cookie or token), logout, /me, locale
    LegalController.php                 documents, status, accept
    Student/PortalController.php        dashboard, courses, books, certificates (+PDF), payments
    Teacher/*                           students, sessions, payments, certificates, courses, books, stats, lookups
    Admin/*                             teachers + subscriptions, overview, users, legal audit
  Http/Middleware/
    SetLocale.php                       per-request locale (users.locale; staff forced to EN)
    EnsureRole.php
    EnsureStudentSubscribed.php         403 subscription_pending / subscription_expired
    EnsureTeacherSubscribed.php         403 teacher_subscription_inactive (the brief's EnsureAdminSubscribed)
    EnsureTermsAccepted.php             409 terms_outdated on every authenticated route
  Http/Requests/                        validation for every write endpoint
  Http/Resources/                       JSON shapes
  Models/                               User, TeacherProfile, Student, Subscription, Payment, Course,
                                        CourseLevel, Book, ClassSession (table "sessions"), Certificate,
                                        LegalDocument, LegalAcceptance (append-only)
  Policies/                             Student/Certificate/Payment/ClassSession/Course/TeacherProfile
  Services/                             LegalService, PaymentService, CertificateService, StatsService, ArabicShaper
config/legal.php                        legal document version registry
config/academy.php                      brand, domain, currency, default subscription months
database/{migrations,seeders,factories}
lang/{en,ar}/                           validation, auth, messages, certificate, legal
resources/legal/{en,ar}/{terms,privacy}.md (+ archive/)
resources/guides/{parent,teacher}.html  help guides served at /guide/parent and /guide/teacher
resources/views/app.blade.php           SPA shell
resources/views/pdf/certificate.blade.php
resources/fonts/Cairo-*.ttf             fonts for dompdf
resources/js/
  app.js, App.vue, i18n.js
  locales/{en,ar}.json
  lib/api.js                            axios + interceptor (401/403/409 routing)
  stores/auth.js                        Pinia
  router/index.js                       routes + guards
  layouts/                              Auth, Plain, Student, Staff (both bilingual)
  components/                           LanguageSwitcher, AppFooter, TermsBanner, LevelStepper, …
  pages/shared/                         Login, Register, AcceptTerms, LegalPage, NotFound
  pages/student/                        Dashboard, Courses, Books, Certificates, Payments, Profile, Pending
  pages/teacher/                        Students, StudentDetail, Payments, Stats, Certificates, Courses, Books, Locked, Profile
  pages/admin/                          Overview, Teachers, Users, Acceptances
public/fonts/                           self-hosted woff2 (Cairo, Inter)
storage/app/certificates/               generated PDFs ("certificates" disk, never public)
tests/Feature/AppFlowTest.php
```

### Teacher codes, QR sign-up and notifications

* Every teacher has a unique 6-character **join code** (`teacher_profiles.code`), shown with a **QR code** on *My students* and *Profile*. Teachers can copy the sign-up link, download or print the QR, and create a new code; the old code then stops working.
* The QR encodes `APP_URL/register?teacher=CODE`, so **set `APP_URL` to the real domain** in production. Opening it fills in the code on the sign-up form, which checks it live and shows the teacher's name. If the parent goes through the login page instead, it shows who they are joining.
* **Sign-up requires a valid teacher code.** The child is linked to that teacher, and the teacher gets an in-app **notification** (the bell in the panel; Laravel database notifications). Opening it goes to the student, where the teacher records and confirms the payment to activate the plan.
* A signed-in parent whose child has **no teacher** enters (or scans) a code on the waiting screen (`POST /api/student/link-teacher`), and the teacher is notified. Once linked, only the admin can move the child.
* Codes ignore case, spaces and dashes. The public lookup `GET /api/teacher-code/{code}` is rate-limited.

### Help guides

* **`/guide/parent`**: bilingual (Arabic RTL / English) guide for families, with a clickable phone mock-up of the app, getting-started steps, subscription statuses, privacy and FAQ.
* **`/guide/teacher`**: bilingual (Arabic RTL / English) guide for teachers, covering the workflow, the rules the app enforces, teacher vs admin, tips, FAQ and an interactive payment-confirmation demo.

They are self-contained HTML files in `resources/guides/`, served by `GuideController`. They use the same self-hosted fonts as the app, so they work offline in a WebView. They are linked from the login screen, the app footers (parents get the parent guide, staff get the teacher guide) and the pending screen. To edit one, change the HTML file; no build step is needed.

## 4. Business rules and where they are enforced

All rules are enforced **on the server**. The Vue guards only send the user to the right screen first.

* **Middleware order** for authenticated API routes (`routes/api.php`): `auth:sanctum` → `terms` → `role:*` → `student.subscribed` / `teacher.subscribed`.
* **Teacher isolation**: every staff query goes through `Student::scopeVisibleTo($user)` (teacher: `teacher_id = me`; admin: all), *and* each record action is checked by a Policy. Only an admin may set `teacher_id` (the Form Requests use `prohibitedIf`).
* **Subscriptions**: a parent's access requires the latest `subscriptions` row to be `active` with `end_at` in the future. Confirming a payment (`PaymentService::confirm`) activates a pending row or extends an active one.
* **Level track** is per course: `course_levels` define an ordered track, and a student's progress is `students.current_level` on their `course_id`, plus attended `sessions`.
* **Passwords** are hashed (Laravel default). **Login** is limited to 5 attempts per minute per email+IP and 20 per minute per IP. **Registration** is limited to 10 per hour per IP.
* **CSRF**: the Sanctum SPA flow (`/sanctum/csrf-cookie` and the `X-XSRF-TOKEN` header). Bearer-token requests don't need it.
* Laravel's own HTTP session table is renamed to `http_sessions`, because `sessions` is the class-sessions domain table from the brief.

## 5. Localization

* **Every screen is bilingual, for all roles.** Every visible string comes from `resources/js/locales/{ar,en}.json` (UI) or `lang/{ar,en}/*.php` (API messages, validation, certificate text). Course and book titles are stored in both languages (`title_en` / `title_ar`), and the API resolves `title` for the request locale.
* **Staff panel (teachers and admins).** It has the same AR ⇄ EN switch as the parent side. The choice is stored in `users.locale`, and `SetLocale` applies it to API messages, validation errors and dates. Staff UI text lives under the `staff.*` keys in the locale files. Course and book forms take both the EN and AR values whatever the panel language is. When the admin creates a teacher, they pick the teacher's starting language. In the demo data, `teacher@` starts in Arabic and `admin@` in English.
* **Choosing the language**: the switcher writes `localStorage["rihlat.locale"]` and, for a signed-in parent, `PATCH /api/me/locale`, which saves `users.locale`. After sign-in, the account's locale wins, so the choice survives logout and login on any device.
* **Server locale**: `SetLocale` uses `users.locale` for parents, `en` for staff, and the `X-Locale` header (sent by the SPA) for guests. It also sets `Carbon::setLocale()` and returns a `Content-Language` header. Validation errors therefore come back in the user's language.
* **Numerals**: Western (Latin) digits are used in both languages, via `Intl` with `ar-u-nu-latn`. To show Arabic-Indic digits instead, change `intlLocale()` in `resources/js/i18n.js`.
* **Currency**: euro (`EUR`) by default. To change it, set `ACADEMY_CURRENCY` in `.env` to another ISO code; amounts are formatted per language (`€300.00` in English, `300.00 €` in Arabic).

### How to add a string

1. Add the key to **both** `resources/js/locales/en.json` and `ar.json`. Check parity with:
   `node -e "const a=require('./resources/js/locales/ar.json'),e=require('./resources/js/locales/en.json');const k=(o,p='')=>Object.entries(o).flatMap(([x,v])=>typeof v==='object'?k(v,p+x+'.'):[p+x]);console.log([...new Set(k(e))].filter(x=>!k(a).includes(x)))"`
2. Use it in a component with `{{ t('section.key') }}`. Interpolation uses `{name}`. Avoid a literal `@` or `|` in messages; vue-i18n treats them as syntax.
3. For a message the server returns, add it to `lang/en/messages.php` and `lang/ar/messages.php`, and use `__('messages.key')`.

### How RTL is handled

* `<html lang dir>` is switched by `applyLocale()` (and set before first paint from localStorage in `app.blade.php`, to avoid a flash of left-to-right layout).
* Layout uses only logical utilities (`ms-/me-/ps-/pe-/start-/end-/text-start/border-s`), so it mirrors automatically.
* Directional icons (chevron, arrow) carry `rtl:-scale-x-100`. The level stepper is a flex row in DOM order, so it reads right to left under `dir="rtl"`.
* Arabic in the **PDF**: dompdf has no text shaping and no right-to-left layout, so `App\Services\ArabicShaper` converts each line to the correct Arabic letter forms and reorders it before rendering (Latin names, numbers and URLs keep their order).

## 6. Embed in Android / iOS WebView

The whole app is one deployable unit. `npm run build` outputs to `public/build`, and Laravel serves the SPA shell for every non-API path.

**Cookie vs bearer token**

* *Same-origin WebView* (it loads `https://rihlat-al-ilm.com` directly): cookie auth works as it does in a browser. Enable cookies and third-party cookies (Android: `CookieManager.setAcceptThirdPartyCookies(webView, true)`; iOS `WKWebView` keeps cookies in `WKHTTPCookieStore`).
* *Bundled or local-origin WebView* (Capacitor `capacitor://localhost`, `https://localhost`): use **bearer tokens**. Before the SPA loads, the shell sets `window.RihlatNative = true`. The SPA then sends `device_name` on login and register, receives `token`, and stores it in `localStorage["rihlat.token"]`. A shell that already holds a token can inject `window.RIHLAT_TOKEN`. Every request sends `Authorization: Bearer …`, and logout revokes the token.

**CORS origins**: set `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS` in `.env`. The defaults include `capacitor://localhost`, `ionic://localhost`, `https://localhost`, the Vite dev server and the production domains. `supports_credentials` is on, and `Content-Disposition` is exposed for downloads.

**PDF downloads**: certificates are plain authenticated GET URLs (`/api/student/certificates/{id}/download`, `/api/teacher/certificates/{id}/download`). No `window.open` or popups are used anywhere.
* Cookie mode: the link just works.
* Token mode: intercept URLs matching `/api/.*/certificates/\d+/download` (Android `shouldOverrideUrlLoading`/`DownloadListener`; iOS `WKNavigationDelegate` / `WKDownload`). Fetch the file with the bearer header, then open the OS share or save sheet.

**Language inside the WebView**: the AR/EN toggle works without a reload. It flips `<html dir>`, saves to localStorage, and updates `users.locale` on the server. On the next launch the saved value is applied before first paint, and after login the account's locale wins. This applies to staff pages too (Arabic RTL or English LTR, per account). The shell does not need to set the device locale. Fonts are bundled, so Arabic renders offline.

**Mobile constraints**: the layout is mobile-first, usable at 360px with no horizontal scroll in either direction (wide tables scroll inside their card), tap targets are at least 44px, the viewport meta tag is set, and the parent portal has a bottom tab bar on phones.

## 7. Regulations & Compliance

> ⚠️ **Not legal advice.** This project builds the **app-side mechanism**:
> documents, versioning, acceptance records and gating. The Terms of Service
> and Privacy Policy in `resources/legal/` are app-specific **drafts** and
> **must be reviewed by a qualified lawyer before production use.**
> Placeholders to complete: the governing-law jurisdiction (Terms §11),
> the academy's legal entity and address, retention periods, and refund policy.

**Where the documents live**

* `resources/legal/en/terms.md`, `resources/legal/ar/terms.md`, `resources/legal/en/privacy.md`, `resources/legal/ar/privacy.md`. Superseded versions live in `resources/legal/{en,ar}/archive/`.
* They are rendered server-side from Markdown (raw HTML is escaped) and served by `GET /api/legal/{slug}` in the reader's locale. No legal text is hardcoded in Vue.
* The guardian-consent wording is in `lang/{en,ar}/legal.php` and `locales/*.json`.
* Children's data: the Privacy Policy explains what is collected, why, who sees it (the parent, the assigned teacher and academy admins), retention, and deletion rights. It states that the **account holder must be 18 or older** (`config/legal.php` → `minimum_account_holder_age`).

**Versioning**

* `config/legal.php` lists every version: `version`, `published_at`, per-locale file paths, and a "what changed" summary.
* `php artisan legal:sync` (also run by the seeder) writes rows to `legal_documents`. The **current** version is the latest one with `published_at <= now`.
* Tags look like `terms@2025-06-01`.

**How to bump a version**

1. Copy the current file to `archive/{slug}-{old-version}.md` and point the old config entry's paths at it.
2. Edit `resources/legal/{en,ar}/{slug}.md`.
3. Add a new entry with a new `version`, a `published_at` and a `changes` summary.
4. Run `php artisan legal:sync`.

If `published_at` is in the **future**, users see a non-blocking banner ("Our Terms have been updated — please review") and can accept early. From that date on, the gate blocks anyone who has not accepted it.

**Acceptance records**

* `legal_acceptances` (`user_id, document_slug, document_version, locale, accepted_at, ip_address, user_agent`) is **append-only**: the `LegalAcceptance` model throws on update or delete, and no endpoint modifies it. If an account is deleted, its rows are kept with `user_id` set to null, as an audit trail. Note that app-layer protection does not stop raw SQL; add database permissions or triggers in production if you need that.
* **Registration**: two separate, unchecked checkboxes: (1) Terms + Privacy, and (2) the guardian data-processing consent. `RegisterRequest` rejects the request unless `terms_accepted`, `privacy_accepted` and `guardian_consent` are all `accepted`. On success, all three are recorded against the current versions.
* **Gate**: `EnsureTermsAccepted` runs on **every** authenticated route for all roles. Only logout, `/me`, locale and the legal endpoints are exempt. If the user has not accepted the current version of each required document, it returns `409 {code: "terms_outdated", outstanding}`, and the axios interceptor opens **AcceptTerms**. Students need `terms`, `privacy` and `guardian_consent`; staff need `terms` and `privacy` (no guardian consent). Families and teachers created by staff accept on their own first login; nobody accepts on their behalf.
* **Re-acceptance**: a user who accepted an older version sees only the documents that changed, with the "what changed" note, a link to the full text, and a tick for each document. `AcceptLegalRequest` checks that every outstanding document is included.
* **Visibility**: Terms & Privacy links are in every footer. The profile pages show "Accepted on … — version …". Payment screens on both the parent and staff sides show "Payments are governed by the Terms of Service". Each certificate PDF carries a line saying it is issued subject to the Terms, in the certificate's language. Admins can browse the full log under **Admin → Legal audit**.

## 8. Decisions taken

| Question | Decision |
|---|---|
| Level track | Per course (`course_levels`). Progress is `current_level` on the enrolled course, plus sessions. |
| Auth | Sanctum cookie for the browser **and** bearer tokens now, for the WebView. |
| Subscriptions | A seeded **super-admin** switches teacher subscriptions. Parent subscriptions are activated by confirming a payment. |
| Certificate language | Follows the parent's `locale` by default; the teacher can override it per certificate. |
| SPA architecture | A **separate Vue SPA** (Vite + Vue Router) rather than Inertia: the native wrapper needs a clean JSON API with token auth, and the router guards and axios interceptor map directly onto the 401/403/409 contract. |
| Legal text | App-specific drafts, clearly marked for review by counsel. |
| Child-data consent | A **separate** checkbox and a separate acceptance record (`guardian_consent`). |
| Numerals | Western digits in both languages. |
