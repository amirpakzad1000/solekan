<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Illuminate\Support\Str;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\Article\Infrastructure\Services\ArticleContentHealth;
use Studiobarg\SeoMonitor\Application\DTOs\SeoActionCandidate;
use Studiobarg\SeoMonitor\Domain\Ports\EditorialActionSourceInterface;

final class ArticleEditorialActionSource implements EditorialActionSourceInterface
{
    public function __construct(private readonly ArticleContentHealth $health) {}

    public function candidates(int $sampleSize): iterable
    {
        // Use the existing editorial checklist, never draft content or a fabricated ranking score.
        foreach (array_intersect(['fa', 'en'], (array) config('seo.locales', ['fa', 'en'])) as $locale) {
            $translations = ArticleTranslationModel::query()->where('locale', $locale)->ready()
                ->whereNotNull('title')->whereRaw("TRIM(title) <> ''")
                ->whereHas('article', fn ($query) => $query->published())
                ->with('article.translations')
                ->orderByRaw('CASE WHEN updated_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('updated_at')->orderBy('id')->limit($sampleSize)->get();

            foreach ($translations->chunk(20) as $batch) {
                $articles = $batch->pluck('article')->filter()->unique('id')->values();
                foreach ($this->health->forArticles($articles, $locale) as $report) {
                    if (! $report->seo?->public || ! $report->seo->selfUrl || ! $report->seo->shouldIncludeInSitemap()) {
                        continue;
                    }
                    $lowChecklist = $report->score !== null && $report->score < 70;
                    if (! $report->reviewDue && ! $lowChecklist) {
                        continue;
                    }

                    $failed = array_values(array_map(
                        fn ($check) => $check['key'],
                        array_filter($report->checks, fn ($check) => $check['passed'] === false),
                    ));
                    yield new SeoActionCandidate(
                        scope: 'local', kind: 'article_review',
                        target: (string) $report->seo->modelId . ':' . $locale,
                        label: Str::limit($report->title, 200),
                        url: $report->seo->selfUrl,
                        priority: $lowChecklist && $report->reviewDue ? 70 : ($lowChecklist ? 65 : 50),
                        evidence: [
                            'article_id' => (string) $report->seo->modelId,
                            'locale' => $locale, 'last_modified' => $report->lastModified,
                            'review_due' => $report->reviewDue, 'review_after_days' => $this->health->reviewAfterDays(),
                            'checklist_score' => $report->score, 'failed_checks' => $failed,
                        ],
                    );
                }
            }
        }
    }
}
