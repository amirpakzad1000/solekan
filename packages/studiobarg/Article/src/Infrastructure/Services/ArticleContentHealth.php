<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Studiobarg\Article\Application\DTO\ArticleBodyFacts;
use Studiobarg\Article\Application\DTO\ArticleHealthReport;
use Studiobarg\Article\Application\Services\ArticleBodyInspector;
use Studiobarg\Article\Application\Services\ArticleContentRenderer;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Seo\Application\DTOs\ContentSeoState;

/** Editorial checklist, deliberately separate from SEO Monitor and Google ranking. */
final class ArticleContentHealth
{
    public function __construct(
        private readonly ArticleSeoStateQuery $states,
        private readonly ArticleContentRenderer $renderer,
        private readonly ArticleBodyInspector $inspector,
    ) {}

    /** @return array<string, ArticleHealthReport> keyed by ID; bounded by the caller's paginator. */
    public function forArticles(Collection $articles, string $locale): array
    {
        $states = $this->states->forArticles($articles, $locale);
        $reports = [];
        foreach ($articles as $article) {
            $reports[$article->id] = $this->report($article, $locale, $states[$article->id] ?? null);
        }
        return $reports;
    }

    public function reviewAfterDays(): int
    {
        return max(1, min(3650, (int) config('article.content_health.review_after_days', 180)));
    }

    private function report(ArticleModel $article, string $locale, ?ContentSeoState $state): ArticleHealthReport
    {
        $translation = $article->translationForLocale($locale);
        $title = trim((string) $translation?->title);
        $translationStatus = !$translation || $title === '' ? 'missing' : (string) $translation->translation_status;
        $body = new ArticleBodyFacts('', 0, 0, 0, 0, []);
        if ($translation) {
            try {
                // Use the same renderer as the public article (Editor.js first, then legacy HTML).
                $html = $this->renderer->render($translation->body_html, $translation->body_delta, $locale);
                $body = $this->inspector->inspect($html, (string) config('app.url'), $state?->selfUrl);
            } catch (\Throwable $exception) {
                report($exception);
                $body = new ArticleBodyFacts('', 0, 0, 0, 0, [], false);
            }
        }

        $metaTitle = trim((string) $state?->metaTitle);
        $metaDescription = trim((string) $state?->metaDescription);
        $excerpt = trim(strip_tags((string) $translation?->excerpt));
        $hasText = $body->words > 0;
        $headingThreshold = max(1, (int) config('article.content_health.subheading_review_words', 180));
        $criteria = [
            ['title', 10, $title !== ''],
            ['body', 25, $body->analyzed ? $hasText : null],
            ['translation', 15, $translationStatus === 'ready'],
            ['meta_title', 10, $metaTitle !== '' && mb_strlen($metaTitle) <= 60],
            ['meta_description', 10, $metaDescription !== '' && mb_strlen($metaDescription) <= 160],
            ['excerpt', 10, $excerpt !== ''],
            ['structure', 10, $body->analyzed ? ($hasText && $body->bodyH1s === 0 && ($body->words < $headingThreshold || $body->subheadings > 0)) : null],
            ['contextual_links', 10, $body->analyzed ? $body->internalPaths !== [] : null],
        ];
        $score = 0;
        $checks = [];
        foreach ($criteria as [$key, $weight, $passed]) {
            $checks[] = compact('key', 'weight', 'passed');
            if ($passed === true) {
                $score += $weight;
            }
        }

        $modified = $state?->lastModified;
        $reviewDue = $state?->public === true && $modified !== null
            && CarbonImmutable::parse($modified)->lte(now()->subDays($this->reviewAfterDays()));

        return new ArticleHealthReport(
            (string) $article->id, $locale, $title, $translationStatus,
            $body->analyzed ? $score : null, $checks, $body, $state, $reviewDue, $modified,
        );
    }
}
