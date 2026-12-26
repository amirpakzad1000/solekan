<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Seo\Application\DTOs\ContentSeoState;

final class ArticleSeoStateQuery
{
    /** @return array<string, ContentSeoState> */
    public function forArticle(ArticleModel $article, bool $includeSchema = true): array
    {
        $locales = array_unique(array_merge((array) config('seo.locales', config('locale.supported', ['fa', 'en'])), [app()->getLocale()]));
        return iterator_to_array($this->forBatch(collect([$article]), null, $includeSchema, $locales));
    }

    /** Batch evaluation for an already paginated editorial or suggestion query.
     * @return array<string, ContentSeoState> keyed by article ID
     */
    public function forArticles(Collection $articles, string $locale): array
    {
        $states = [];
        if ($articles->isEmpty()) {
            return $states;
        }

        foreach ($this->forBatch($articles, $locale, false) as $state) {
            $states[$state->modelId] = $state;
        }
        return $states;
    }

    /** @return iterable<ContentSeoState> */
    public function states(?string $locale = null, bool $publicOnly = true, bool $includeSchema = false): iterable
    {
        $query = ArticleModel::query()->with('translations');
        if ($publicOnly) {
            $query->published();
        }
        foreach ($query->lazyById(200)->chunk(200) as $articles) {
            $batch = new \Illuminate\Database\Eloquent\Collection($articles->all());
            if ($includeSchema) {
                $batch->loadMissing(['author', 'media']);
            }
            foreach ($this->forBatch($batch, $locale, $includeSchema) as $state) {
                yield $state;
            }
        }
    }

    /** @return iterable<string, ContentSeoState> */
    private function forBatch(Collection $articles, ?string $locale, bool $includeSchema, ?array $locales = null): iterable
    {
        $locales ??= $locale !== null ? [$locale] : (array) config('seo.locales', config('locale.supported', ['fa', 'en']));
        $types = array_unique(['article', 'Article', ArticleModel::class, Article::class, (new ArticleModel())->getMorphClass()]);
        $ids = $articles->pluck('id')->all();
        $slugs = DB::table('slugs')->whereIn('model_type', $types)->whereIn('model_id', $ids)
            ->whereIn('locale', $locales)->where('status', 'active')->orderByDesc('updated_at')->get()
            ->groupBy(fn ($row) => $row->model_id . ':' . $row->locale);
        $metas = DB::table('seo_meta')->whereIn('model_type', $types)->whereIn('model_id', $ids)
            ->where('context', 'article')->whereIn('locale', $locales)->orderByDesc('updated_at')->get()
            ->groupBy(fn ($row) => $row->model_id . ':' . $row->locale);
        foreach ($articles as $article) {
            $article->loadMissing($includeSchema ? ['translations', 'author', 'media'] : ['translations']);
            foreach ($locales as $language) {
                $translation = $article->translationForLocale($language);
                if (!$translation) {
                    continue;
                }
                $key = $article->id . ':' . $language;
                $slugRow = $slugs->get($key, collect())->firstWhere('model_type', $article->getMorphClass())
                    ?? $slugs->get($key, collect())->first();
                $meta = $metas->get($key, collect())->firstWhere('model_type', $article->getMorphClass())
                    ?? $metas->get($key, collect())->first();
                $slug = ArticleModel::toRouteSlug($slugRow->slug ?? null, $language);
                if ($slug && (str_contains(rawurldecode($slug), '/') || in_array(rawurldecode($slug), ['.', '..'], true) || preg_match('/[\x00-\x20?#\\\\]/u', rawurldecode($slug)))) {
                    $slug = null;
                }
                $self = $slug ? $this->url('articles.show', ['locale' => $language, 'article' => $slug]) : null;
                $public = $article->status === 'published' && !$article->trashed()
                    && $article->published_at && !$article->published_at->isFuture()
                    && (!$article->scheduled_at || !$article->scheduled_at->isFuture())
                    && $translation->translation_status === 'ready' && filled(trim((string) $translation->title));
                $robots = trim((string) ($meta->robots ?? '')) ?: 'index,follow';
                if (!$public || !$self || ($meta !== null && !(bool) $meta->is_active)) {
                    $robots = 'noindex,follow';
                }
                $canonical = $this->httpUrl($meta->canonical ?? null) ?? $self;
                if (ContentSeoState::sameUrl($canonical, $self)) {
                    $canonical = $self;
                }
                $modified = $translation->updated_at;
                if ($article->published_at && (!$modified || $modified->lt($article->published_at))) {
                    $modified = $article->published_at;
                }
                $state = new ContentSeoState(
                    (string) $article->id, $language, $slug ?? (string) $article->id, $self, $canonical, $robots,
                    (bool) $public, $modified?->toAtomString(), $meta->meta_title ?? null, $meta->meta_description ?? null,
                );

                if ($includeSchema && $state->shouldIncludeInSitemap()) {
                    $image = null;
                    try {
                        $path = $article->featured_image_url;
                        $image = $path ? $this->httpUrl(str_starts_with($path, '/') ? rtrim(config('app.url'), '/') . $path : $path) : null;
                    } catch (\Throwable $exception) {
                        report($exception);
                    }
                    $state = new ContentSeoState(
                        $state->modelId, $state->locale, $state->slug, $state->selfUrl, $state->canonicalUrl,
                        $state->robots, $state->public, $state->lastModified, $state->metaTitle, $state->metaDescription,
                        $this->schema($article, $translation, $state, $image), $image,
                    );
                }
                yield $language => $state;
            }
        }
    }

    private function url(string $route, array $parameters): ?string
    {
        if (!Route::has($route)) {
            return null;
        }
        return rtrim((string) config('app.url'), '/') . '/' . ltrim(route($route, $parameters, false), '/');
    }

    private function httpUrl(?string $url): ?string
    {
        if (!$url || preg_match('/[\x00-\x20\\\\]/u', $url)) {
            return null;
        }
        $parts = parse_url($url);
        return is_array($parts) && !empty($parts['host']) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !isset($parts['fragment']) && !isset($parts['user']) && !isset($parts['pass'])
            ? $url : null;
    }

    private function schema(ArticleModel $article, object $translation, ContentSeoState $state, ?string $image): array
    {
        $site = (string) config('seo_templates.site_name', config('app.name', 'StudioBarg'));
        $post = [
            '@type' => 'BlogPosting',
            '@id' => $state->selfUrl . '#article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $state->selfUrl],
            'headline' => (string) $translation->title,
            'inLanguage' => $state->locale,
            'datePublished' => $article->published_at->toAtomString(),
            'dateModified' => $state->lastModified,
            'publisher' => ['@type' => 'Organization', 'name' => $site],
        ];
        $description = Str::limit(trim(strip_tags((string) ($translation->excerpt ?? ''))), 160);
        if ($description !== '') {
            $post['description'] = $description;
        }
        if ($image) {
            $post['image'] = [$image];
        }
        $author = trim((string) ($article->author?->name ?? $article->author?->full_name ?? ''));
        if ($author !== '') {
            $post['author'] = ['@type' => 'Person', 'name' => $author];
            if (Route::has('articles.author') && $article->author_id) {
                $post['author']['url'] = $this->url('articles.author', ['locale' => $state->locale, 'author_id' => $article->author_id]);
            }
        }

        $graph = [$post];
        if ($indexUrl = $this->url('articles.index', ['locale' => $state->locale])) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $state->locale === 'fa' ? 'مقالات' : 'Articles', 'item' => $indexUrl],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => (string) $translation->title, 'item' => $state->selfUrl],
                ],
            ];
        }
        $faqs = app(\Studiobarg\Article\Domain\Interfaces\ArticleFaqProvider::class)->getFaqs((string) $article->id, $state->locale);
        if ($faqs !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $state->selfUrl . '#faq',
                'inLanguage' => $state->locale,
                'mainEntity' => array_map(static fn ($faq) => [
                    '@type' => 'Question',
                    'name' => (string) $faq->question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) $faq->answer],
                ], $faqs),
            ];
        }
        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }
}
