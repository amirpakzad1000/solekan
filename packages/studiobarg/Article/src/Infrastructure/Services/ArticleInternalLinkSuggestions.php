<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Article\Application\DTO\ArticleBodyFacts;
use Studiobarg\Article\Application\Services\ArticleBodyInspector;
use Studiobarg\Article\Infrastructure\Adapters\EloquentRelatedContentQuery;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

/**
 * Read-only editorial suggestions. Taxonomy/explicit relations first, exact phrase
 * matches as a ranking signal; never writes links to the article or makes HTTP requests.
 */
final class ArticleInternalLinkSuggestions
{
    private const CANDIDATE_LIMIT = 80;
    private const ARTICLE_LIMIT = 6;
    private const RELATED_LIMIT = 3;

    public function __construct(
        private readonly ArticleSeoStateQuery $states,
        private readonly ArticleBodyInspector $inspector,
        private readonly EloquentRelatedContentQuery $related,
    ) {}

    /** @return list<array{kind:string,title:string,url:string,reasons:list<string>,phraseMatch:bool}> */
    public function forArticle(ArticleModel $source, string $locale, ArticleBodyFacts $body): array
    {
        if (!$body->analyzed || trim((string) $source->translationForLocale($locale)?->title) === '') {
            return [];
        }

        $site = (string) config('app.url');
        $seen = array_fill_keys($body->internalPaths, true);
        $cards = [];
        $take = function (string $kind, string $title, string $url, array $reasons, bool $phrase) use (&$seen, &$cards, $site): bool {
            $path = $this->inspector->pathKey($url, $site);
            if ($path === null || isset($seen[$path])) {
                return false;
            }
            $seen[$path] = true;
            $cards[] = ['kind' => $kind, 'title' => $title, 'url' => $url, 'reasons' => $reasons, 'phraseMatch' => $phrase];
            return true;
        };

        $candidates = $this->articleCandidates($source, $locale)->get();
        $states = $this->states->forArticles($candidates, $locale);
        $ranked = [];
        foreach ($candidates as $candidate) {
            $state = $states[$candidate->id] ?? null;
            if (!$state?->shouldIncludeInSitemap()) {
                continue;
            }

            $title = trim((string) $candidate->translationForLocale($locale)?->title);
            $tags = (int) $candidate->shared_tag_count;
            $services = (int) $candidate->shared_service_count;
            $category = $source->category_id && $candidate->category_id === $source->category_id;
            $phrase = $this->inspector->containsPhrase($body->text, $title);
            $reasons = array_values(array_filter([
                $tags > 0 ? 'shared_tags' : null,
                $services > 0 ? 'shared_services' : null,
                $category ? 'shared_category' : null,
            ]));
            $ranked[] = [
                'title' => $title, 'url' => $state->selfUrl, 'reasons' => $reasons, 'phrase' => $phrase,
                'weight' => min($tags, 5) * 4 + min($services, 5) * 5 + ($category ? 2 : 0) + ($phrase ? 3 : 0),
                'id' => (string) $candidate->id,
            ];
        }
        usort($ranked, static fn ($a, $b) => ($b['weight'] <=> $a['weight']) ?: strcmp($a['id'], $b['id']));
        $count = 0;
        foreach ($ranked as $candidate) {
            if ($take('article', $candidate['title'], $candidate['url'], $candidate['reasons'], $candidate['phrase'])) {
                if (++$count >= self::ARTICLE_LIMIT) {
                    break;
                }
            }
        }

        // Reuse Phase 3's actual related content rules, including a draft editorial source.
        // Fetch a few extra to allow links already present in the body to be excluded.
        $related = $this->related->forEditorialArticle((string) $source->id, $locale, 6);
        foreach (['services' => 'service', 'portfolios' => 'portfolio'] as $group => $kind) {
            $count = 0;
            foreach ($related[$group] as $candidate) {
                $title = $candidate['title'];
                if ($take($kind, $title, $candidate['url'], ['related_content'], $this->inspector->containsPhrase($body->text, $title))) {
                    if (++$count >= self::RELATED_LIMIT) {
                        break;
                    }
                }
            }
        }

        return $cards;
    }

    private function articleCandidates(ArticleModel $source, string $locale): Builder
    {
        $id = (string) $source->id;
        $tags = DB::table('article_tag as candidate_tag')
            ->whereColumn('candidate_tag.article_id', 'articles.id')
            ->whereIn('candidate_tag.tag_id', DB::table('article_tag')->select('tag_id')->where('article_id', $id));
        $services = Schema::hasTable('article_service')
            ? DB::table('article_service as candidate_service')
                ->whereColumn('candidate_service.article_id', 'articles.id')
                ->whereIn('candidate_service.service_id', DB::table('article_service')->select('service_id')->where('article_id', $id))
            : null;

        $query = ArticleModel::query()->published()->withPublicTranslation($locale)
            ->where('articles.id', '<>', $id)->select('articles.*')
            ->selectSub((clone $tags)->selectRaw('COUNT(DISTINCT candidate_tag.tag_id)'), 'shared_tag_count')
            ->with(['translations' => fn ($q) => $q->where('locale', $locale)])
            ->where(function ($q) use ($source, $tags, $services) {
                $q->whereExists((clone $tags)->selectRaw('1'));
                if ($source->category_id) {
                    $q->orWhere('articles.category_id', $source->category_id);
                }
                if ($services) {
                    $q->orWhereExists((clone $services)->selectRaw('1'));
                }
            });
        if ($services) {
            $query->selectSub((clone $services)->selectRaw('COUNT(DISTINCT candidate_service.service_id)'), 'shared_service_count');
        } else {
            $query->selectRaw('0 AS shared_service_count');
        }
        return $query->orderByDesc('shared_tag_count')->orderByDesc('shared_service_count')
            ->orderByDesc('articles.published_at')->orderBy('articles.id')->limit(self::CANDIDATE_LIMIT);
    }
}
