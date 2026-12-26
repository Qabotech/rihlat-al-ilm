<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptLegalRequest;
use App\Models\LegalDocument;
use App\Services\LegalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * Legal documents (public) and acceptance (authenticated, exempt from the
 * terms gate so an outdated user can actually accept).
 */
class LegalController extends Controller
{
    public function __construct(private LegalService $legal) {}

    /** Current versions + titles, in the request locale. */
    public function index(Request $request): JsonResponse
    {
        $locale = $this->locale($request);

        return response()->json([
            'documents' => collect(LegalDocument::SLUGS)->map(function ($slug) use ($locale) {
                $doc = $this->legal->current($slug, $locale);

                return $doc ? [
                    'slug' => $slug,
                    'title' => $doc->title,
                    'version' => $doc->version,
                    'summary_of_changes' => $doc->summary_of_changes,
                    'published_at' => $doc->published_at->toIso8601String(),
                ] : null;
            })->filter()->values(),
            'guardian_consent' => [
                'version' => config('legal.guardian_consent.version'),
                'title' => __('legal.guardian_consent_title', [], $locale),
                'text' => __('legal.guardian_consent_text', [], $locale),
            ],
        ]);
    }

    /** One document as rendered HTML. ?version=YYYY-MM-DD for an older one. */
    public function show(Request $request, string $slug): JsonResponse
    {
        abort_unless(in_array($slug, LegalDocument::SLUGS, true), 404);
        $locale = $this->locale($request);

        $doc = $request->filled('version')
            ? LegalDocument::where(['slug' => $slug, 'locale' => $locale, 'version' => (string) $request->query('version')])->firstOrFail()
            : $this->legal->current($slug, $locale);

        abort_if($doc === null, 404);

        return response()->json($this->legal->present($doc));
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'outstanding' => $this->legal->outstandingFor($user),
            'current' => $this->legal->currentVersions(),
            'upcoming' => $this->legal->upcomingFor($user),
            'required' => $this->legal->requiredSlugsFor($user),
        ]);
    }

    public function accept(AcceptLegalRequest $request): JsonResponse
    {
        $user = $request->user();
        $records = $this->legal->recordAcceptance($user, $request->validated('documents'), $request, $request->boolean('upcoming'));

        return response()->json([
            'message' => __('messages.terms_accepted'),
            'recorded' => $records->map(fn ($a) => ['slug' => $a->document_slug, 'version' => $a->document_version]),
            'outstanding' => $this->legal->outstandingFor($user),
            'upcoming' => $this->legal->upcomingFor($user),
        ]);
    }

    /** Staff always read English; students their saved locale; guests ?locale. */
    private function locale(Request $request): string
    {
        $user = $request->user('sanctum');
        if ($user) {
            return $user->effectiveLocale();
        }
        $l = $request->query('locale', App::getLocale());

        return in_array($l, ['ar', 'en'], true) ? $l : 'ar';
    }
}
