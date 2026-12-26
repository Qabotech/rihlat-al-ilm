<?php

namespace App\Services;

use App\Models\LegalAcceptance;
use App\Models\LegalDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * All terms/privacy logic: which versions are current, what a user still has
 * to accept, rendering bodies, and writing (append-only) acceptance records.
 */
class LegalService
{
    /** Current published LegalDocument for a slug + locale (latest published_at <= now). */
    public function current(string $slug, string $locale): ?LegalDocument
    {
        return LegalDocument::query()
            ->where('slug', $slug)
            ->where('locale', $locale)
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->first();
    }

    /** Map of slug => current version string, including guardian consent. */
    public function currentVersions(): array
    {
        $versions = [];
        foreach (LegalDocument::SLUGS as $slug) {
            $versions[$slug] = $this->current($slug, 'en')?->version;
        }
        $versions[LegalAcceptance::GUARDIAN_CONSENT] = config('legal.guardian_consent.version');

        return array_filter($versions);
    }

    /** Documents a user of this role must have accepted. Guardian consent is student-only. */
    public function requiredSlugsFor(User $user): array
    {
        $slugs = LegalDocument::SLUGS;
        if ($user->isStudent()) {
            $slugs[] = LegalAcceptance::GUARDIAN_CONSENT;
        }

        return $slugs;
    }

    /** Latest acceptance per slug for a user. */
    public function latestAcceptances(User $user): Collection
    {
        return LegalAcceptance::query()
            ->where('user_id', $user->id)
            ->orderByDesc('accepted_at')
            ->orderByDesc('id')
            ->get()
            ->unique('document_slug')
            ->keyBy('document_slug');
    }

    /** Versions each slug has ever been accepted at, by this user. */
    private function acceptedVersions(User $user): Collection
    {
        return LegalAcceptance::query()
            ->where('user_id', $user->id)
            ->get(['document_slug', 'document_version'])
            ->groupBy('document_slug')
            ->map(fn ($rows) => $rows->pluck('document_version')->unique()->values());
    }

    /**
     * Slugs the user must (re-)accept before using the app: the CURRENT
     * version has never been accepted. (Accepting an upcoming version early
     * counts once it becomes current.)
     *
     * @return array<string, array{current: string, accepted: ?string}>
     */
    public function outstandingFor(User $user): array
    {
        $current = $this->currentVersions();
        $accepted = $this->acceptedVersions($user);
        $latest = $this->latestAcceptances($user);
        $out = [];

        foreach ($this->requiredSlugsFor($user) as $slug) {
            if (! isset($current[$slug])) {
                continue; // nothing published yet
            }
            if (! ($accepted->get($slug)?->contains($current[$slug]) ?? false)) {
                $out[$slug] = ['current' => $current[$slug], 'accepted' => $latest->get($slug)?->document_version];
            }
        }

        return $out;
    }

    /** Next scheduled version per slug (published_at in the future), if any. */
    public function upcomingVersions(): array
    {
        $out = [];
        foreach (LegalDocument::SLUGS as $slug) {
            $doc = LegalDocument::where('slug', $slug)->where('locale', 'en')
                ->where('published_at', '>', now())->orderBy('published_at')->first();
            if ($doc) {
                $out[$slug] = ['version' => $doc->version, 'effective_at' => $doc->published_at->toIso8601String()];
            }
        }

        return $out;
    }

    /**
     * Scheduled versions this user has not accepted yet. Drives the
     * NON-blocking "Our Terms have been updated" banner.
     */
    public function upcomingFor(User $user): array
    {
        $accepted = $this->acceptedVersions($user);

        return array_filter(
            $this->upcomingVersions(),
            fn ($v, $slug) => in_array($slug, $this->requiredSlugsFor($user), true)
                && ! ($accepted->get($slug)?->contains($v['version']) ?? false),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function isUpToDate(User $user): bool
    {
        return $this->outstandingFor($user) === [];
    }

    /**
     * Record acceptance of the CURRENT (or, with \$upcoming, the scheduled)
     * version of each slug. Insert-only.
     *
     * @param  string[]  $slugs
     */
    public function recordAcceptance(User $user, array $slugs, Request $request, bool $upcoming = false): Collection
    {
        $current = $upcoming
            ? array_map(fn ($v) => $v['version'], $this->upcomingVersions())
            : $this->currentVersions();

        return DB::transaction(fn () => collect($slugs)
            ->filter(fn ($slug) => isset($current[$slug]))
            ->map(fn ($slug) => LegalAcceptance::create([
                'user_id' => $user->id,
                'document_slug' => $slug,
                'document_version' => $current[$slug],
                'locale' => $user->effectiveLocale(),
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            ]))
            ->values());
    }

    /** Render a Markdown body to safe HTML (raw HTML in the source is escaped). */
    public function renderHtml(LegalDocument $doc): string
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        return (string) $converter->convert($doc->markdown());
    }

    /** Public JSON shape of a document. */
    public function present(LegalDocument $doc): array
    {
        return [
            'slug' => $doc->slug,
            'version' => $doc->version,
            'tag' => $doc->tag(),
            'locale' => $doc->locale,
            'title' => $doc->title,
            'summary_of_changes' => $doc->summary_of_changes,
            'published_at' => $doc->published_at?->toIso8601String(),
            'html' => $this->renderHtml($doc),
        ];
    }

    /** Upsert legal_documents rows from config/legal.php. Idempotent. */
    public function syncFromConfig(): int
    {
        $count = 0;
        foreach (config('legal.documents') as $slug => $def) {
            foreach ($def['versions'] as $v) {
                foreach ($v['paths'] as $locale => $path) {
                    LegalDocument::updateOrCreate(
                        ['slug' => $slug, 'version' => $v['version'], 'locale' => $locale],
                        [
                            'title' => $def['title'][$locale] ?? $def['title']['en'],
                            'summary_of_changes' => $v['changes'][$locale] ?? null,
                            'published_at' => $v['published_at'],
                            'body_path_or_text' => $path,
                        ]
                    );
                    $count++;
                }
            }
        }

        return $count;
    }
}
