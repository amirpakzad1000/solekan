<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleContentHealth;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\Article\Infrastructure\Services\ArticleInternalLinkSuggestions;
use Studiobarg\Article\Infrastructure\Services\ArticleInternalLinkAudit;
use Studiobarg\Article\Presentation\Http\Controllers\BaseController;
use Studiobarg\Article\Presentation\Support\ArticlePageSeo;

final class ArticleHealthController extends BaseController
{
    private const PER_PAGE = 15;

    public function __construct(
        private readonly ArticleContentHealth $health,
        private readonly ArticleInternalLinkSuggestions $links,
        private readonly ArticlePageSeo $pageSeo,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ArticleModel::class);
        $filters = $request->validate([
            'language' => 'nullable|in:fa,en',
            'status' => 'nullable|in:draft,pending,scheduled,published,archived,rejected',
            'translation' => 'nullable|in:ready,review,missing',
            'review' => 'nullable|in:due',
            'q' => 'nullable|string|max:120',
        ]);
        $locale = $filters['language'] ?? 'fa';
        $query = ArticleModel::query()->with('translations');

        if (!Gate::allows('viewAll', ArticleModel::class)) {
            $query->where('author_id', (string) $request->user()->getAuthIdentifier());
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $translated = static fn ($q) => $q->where('locale', $locale)
            ->whereNotNull('title')->whereRaw("TRIM(title) <> ''");
        match ($filters['translation'] ?? null) {
            'ready' => $query->whereHas('translations', fn ($q) => $translated($q)->where('translation_status', 'ready')),
            'review' => $query->whereHas('translations', fn ($q) => $translated($q)
                ->where(fn ($status) => $status->whereNull('translation_status')->orWhere('translation_status', '<>', 'ready'))),
            'missing' => $query->whereDoesntHave('translations', $translated),
            default => null,
        };
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->whereHas('translations', fn ($q) => $translated($q)->where('title', 'like', '%' . $search . '%'));
        }
        $reviewAfterDays = $this->health->reviewAfterDays();
        if (($filters['review'] ?? null) === 'due') {
            $cutoff = now()->subDays($reviewAfterDays);
            $query->published()->where('published_at', '<=', $cutoff)
                ->whereHas('translations', fn ($q) => $translated($q)->where('translation_status', 'ready')
                    ->where(fn ($dates) => $dates->whereNull('updated_at')->orWhere('updated_at', '<=', $cutoff)));
        }

        // Review the saved content of the current page; no all-site render or per-row link suggestion queries.
        $articles = $query->orderByDesc('created_at')->orderBy('id')->paginate(self::PER_PAGE)
            ->appends(array_filter($filters, static fn ($value) => $value !== null && $value !== ''));
        $reports = $this->health->forArticles($articles->getCollection(), $locale);

        return view('article::admin.article.health.index', compact('articles', 'reports', 'locale', 'filters', 'reviewAfterDays'));
    }

    public function show(Request $request, ArticleModel $article): View
    {
        $this->authorize('view', $article);
        $filters = $request->validate(['language' => 'nullable|in:fa,en']);
        $locale = $filters['language'] ?? 'fa';
        $article->loadMissing('translations');
        $report = $this->health->forArticles(collect([$article]), $locale)[$article->id];
        $translation = $article->translationForLocale($locale);
        $preview = $report->seo && $translation ? $this->pageSeo->fromState($report->seo, $translation) : null;

        $suggestions = [];
        $suggestionsUnavailable = !$report->body->analyzed;
        $relatedAvailable = ArticleContentLinks::available();
        if (!$suggestionsUnavailable) {
            try {
                $suggestions = $this->links->forArticle($article, $locale, $report->body);
            } catch (\Throwable $exception) {
                // Optional suggestions must not prevent the saved-content audit from opening.
                report($exception);
                $suggestionsUnavailable = true;
            }
        }
        $linkAudit = [];
        $linkAuditUnavailable = !$report->body->analyzed;
        if (!$linkAuditUnavailable) {
            try {
                $linkAudit = app(ArticleInternalLinkAudit::class)->inspect($report->body->internalPaths);
            } catch (\Throwable $exception) {
                report($exception);
                $linkAuditUnavailable = true;
            }
        }
        $reviewAfterDays = $this->health->reviewAfterDays();

        return view('article::admin.article.health.show', compact(
            'article', 'report', 'preview', 'locale', 'suggestions', 'suggestionsUnavailable', 'relatedAvailable', 'reviewAfterDays', 'linkAudit', 'linkAuditUnavailable'
        ));
    }
}
