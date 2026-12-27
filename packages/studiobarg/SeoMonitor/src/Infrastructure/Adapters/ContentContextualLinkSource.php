<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Studiobarg\Article\Application\Services\ArticleBodyInspector;
use Studiobarg\Article\Application\Services\ArticleContentRenderer;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\Article\Infrastructure\Services\ArticleInternalLinkAudit;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Seo\Application\DTOs\ContentSeoState;
use Studiobarg\Seo\Application\Services\SeoReadModelBuilder;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\SeoMonitor\Application\DTOs\ContextualLinkPage;
use Studiobarg\SeoMonitor\Domain\Ports\ContextualLinkSourceInterface;
use Studiobarg\Service\Application\Services\ServiceContentRenderer;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

final class ContentContextualLinkSource implements ContextualLinkSourceInterface
{
    public function __construct(
        private readonly ArticleBodyInspector $inspector,
        private readonly ArticleContentRenderer $articleRenderer,
        private readonly ArticleSeoStateQuery $articleStates,
        private readonly ArticleInternalLinkAudit $articleAudit,
    ) {}

    public function inventory(int $limit): array
    {
        $pages = [];
        $coverage = [];
        $warnings = [];
        $locales = array_values(array_intersect(['fa', 'en'], (array) config('seo.locales', ['fa', 'en'])));
        foreach ($locales as $locale) {
            $key = 'article:' . $locale;
            $query = ArticleTranslationModel::query()->where('locale', $locale)->ready()
                ->whereNotNull('title')->whereRaw("TRIM(title) <> ''")
                ->whereHas('article', fn ($query) => $query->published());
            $ids = (clone $query)->orderBy('id')->limit($limit + 1)->pluck('id');
            $coverage[$key] = ['sampled' => min($ids->count(), $limit), 'limited' => $ids->count() > $limit, 'eligible' => 0];
            foreach ($ids->take($limit)->chunk(20) as $chunk) {
                $batch = (clone $query)->whereIn('id', $chunk)->with('article.translations')->get();
                $states = $this->articleStates->forArticles($batch->pluck('article')->filter()->unique('id')->values(), $locale);
                foreach ($batch as $translation) {
                    $state = $states[$translation->article_id] ?? null;
                    if (!$state?->shouldIncludeInSitemap() || !$state->selfUrl) {
                        continue;
                    }
                    $page = $this->page((string) $translation->article_id, 'article', $locale, $translation->title, $state->selfUrl,
                        fn () => $this->articleRenderer->render($translation->body_html, $translation->body_delta, $locale));
                    if ($page !== null) {
                        $pages[] = $page;
                        $coverage[$key]['eligible']++;
                    }
                }
            }
        }

        // Reuse the SEO module's service/page policy and canonical, then verify the
        // real public model, current localized slug and front route before suggesting it.
        foreach (['service', 'page'] as $context) {
            foreach ($locales as $locale) {
                try {
                    [$items, $scope] = $this->otherPages($context, $locale, $limit);
                    array_push($pages, ...$items);
                    $coverage[$context . ':' . $locale] = $scope;
                } catch (\Throwable $exception) {
                    report($exception);
                    $warnings[] = $context . '_unavailable';
                }
            }
        }

        $pages = array_values(array_filter($pages));
        if (array_filter($pages, fn ($page) => $page->titleTextLimited)) {
            $warnings[] = 'title_text_limited';
        }
        if (count(array_filter($pages, fn ($page) => $page->paths === null)) > 0) {
            $warnings[] = 'body_not_inspected';
        }

        // Both existing pivots reference the same tags table. Do not equate
        // unrelated article/service category IDs or guess a semantic relation.
        $tags = [];
        try {
            foreach (['article' => 'article_tag', 'service' => 'service_tag'] as $context => $table) {
                if (!Schema::hasTable($table)) {
                    continue;
                }
                $selected = array_filter($pages, fn ($page) => $page->context === $context);
                $column = $context . '_id';
                $ids = array_values(array_unique(array_map(fn ($page) => $page->id, $selected)));
                $byId = DB::table($table)->whereIn($column, $ids)->get([$column, 'tag_id'])->groupBy($column);
                foreach ($selected as $page) {
                    $tags[$page->key()] = $byId->get($page->id, collect())->pluck('tag_id')->map(fn ($id) => (string) $id)->all();
                }
            }
        } catch (\Throwable $exception) {
            report($exception);
            $warnings[] = 'tags_unavailable';
        }

        return compact('pages', 'coverage', 'warnings', 'tags');
    }

    private function otherPages(string $context, string $locale, int $limit): array
    {
        if ($context === 'service' && (!class_exists(ServiceModel::class)
            || !Route::has('services.category.show') || !Route::has('services.category.service.show'))) {
            throw new \RuntimeException('Service source is unavailable.');
        }
        if ($context === 'page' && (!class_exists(EloquentPage::class) || !Route::has('pages.show'))) {
            throw new \RuntimeException('Page source is unavailable.');
        }

        // The existing read model is locale-dependent. Read only the metadata
        // for this language and restore the caller locale even on failure.
        $previousLocale = app()->getLocale();
        app()->setLocale($locale);
        try {
            $repo = app(SeoRepositoryInterface::class);
            $builder = app(SeoReadModelBuilder::class);
            // The sitemap list repository omits the locale column when hydrating
            // rows and does not apply an exact SEO-meta locale filter. Select
            // bounded IDs explicitly, then hydrate each eligible record via its repository.
            $metadata = DB::table('seo_meta')->where('context', $context)->where('locale', $locale)
                ->where('is_active', true)->orderByDesc('sitemap_priority')->orderByDesc('updated_at')->orderBy('id')
                ->limit($limit + 1)->get(['id', 'model_id', 'model_type', 'canonical', 'robots']);
            $coverage = ['sampled' => min($metadata->count(), $limit), 'limited' => $metadata->count() > $limit];
            $records = $metadata->take($limit)->filter(fn ($row) =>
                !array_intersect(['noindex', 'none'], array_map('trim', explode(',', strtolower((string) $row->robots)))))
                ->groupBy('model_id');
            $ids = $records->keys()->all();
            $models = $context === 'service'
                ? ServiceModel::query()->published()->with(['translations', 'slugs', 'category'])->whereIn('id', $ids)->lazyById(20)
                : EloquentPage::query()->with(['translations', 'slugs'])->whereIn('id', $ids)->lazyById(20);

            $pages = [];
            foreach ($models as $model) {
                $translation = $model->translations->firstWhere('locale', $locale);
                $slug = $model->slugs->where('locale', $locale)->where('status', 'active')->first()?->slug;
                if (!$translation || !filled($translation->title) || !$slug) {
                    continue;
                }
                if ($context === 'service') {
                    if (!$model->getSlugForLocale($locale)) {
                        continue;
                    }
                    $url = $model->path();
                    $render = fn () => app(ServiceContentRenderer::class)->render($translation->description, $locale);
                } else {
                    if ($translation->translation_status !== 'ready' || str_contains($slug, '/')) {
                        continue;
                    }
                    // Page repository matches the stored slug; don't invent a localized alias.
                    $special = ['about-us' => 'pages.about', 'contact-us' => 'pages.contact'][$slug] ?? null;
                    $url = $special && Route::has($special)
                        ? route($special, ['locale' => $locale])
                        : route('pages.show', ['locale' => $locale, 'slug' => $slug]);
                    // Custom about/contact layouts do not uniformly render the generic body.
                    $render = $special ? null : fn () => (string) ($translation->body_html ?? $model->content);
                }
                // Compare exact public route with the configured-site canonical, not with the admin host.
                $path = (string) parse_url($url, PHP_URL_PATH);
                $origin = parse_url((string) config('app.url'));
                if (!is_array($origin) || empty($origin['scheme']) || empty($origin['host'])) {
                    throw new \RuntimeException('The configured site URL is invalid.');
                }
                $url = $origin['scheme'] . '://' . $origin['host'] . (isset($origin['port']) ? ':' . $origin['port'] : '') . $path;

                $match = false;
                foreach ($records->get($model->id, collect()) as $row) {
                    if (!in_array($row->model_type, [$context, get_class($model), $model->getMorphClass()], true)) {
                        continue;
                    }
                    // Do not turn malformed stored canonicals into self-canonical links.
                    if (filled($row->canonical) && !ContentSeoState::sameUrl($row->canonical, $url)) {
                        continue;
                    }
                    $meta = $repo->findById((string) $row->id);
                    if (!$meta || !$meta->isActive() || $meta->locale() !== $locale
                        || array_intersect(['noindex', 'none'], array_map('trim', explode(',', strtolower($meta->robots()))))
                        || ($meta->canonical() !== null && !ContentSeoState::sameUrl($meta->canonical()->value(), $url))) {
                        continue;
                    }
                    $read = $builder->build($meta);
                    if ($read->shouldIndex && $read->shouldIncludeInSitemap && ContentSeoState::sameUrl($read->canonical, $url)) {
                        $match = true;
                        break;
                    }
                }
                if ($match) {
                    $page = $this->page((string) $model->id, $context, $locale, $translation->title, $url, $render);
                    if ($page !== null) {
                        $pages[] = $page;
                    }
                }
            }

            $coverage['eligible'] = count($pages);
            return [$pages, $coverage];
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    private function page(string $id, string $context, string $locale, string $title, string $url, ?callable $render): ?ContextualLinkPage
    {
        $path = $this->inspector->pathKey($url, (string) config('app.url'));
        if ($path === null || strlen($url) > 2048 || strlen($path) > 2048) {
            return null;
        }
        $paths = null;
        $text = '';
        $textLimited = false;
        if ($render !== null) {
            try {
                $html = $render();
                // Never treat a truncated body as a complete observation.
                if (strlen($html) <= 500_000) {
                    $facts = $this->inspector->inspect($html, (string) config('app.url'), $url);
                    if ($facts->analyzed && count($facts->internalPaths) <= 200
                        && !array_filter($facts->internalPaths, fn ($link) => strlen($link) > 2048)) {
                        $paths = $facts->internalPaths;
                        $textLimited = strlen($facts->text) > 64_000;
                        $text = mb_strcut($facts->text, 0, 64_000, 'UTF-8');
                    }
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return new ContextualLinkPage($id, $context, $locale, Str::limit(trim($title), 200), $url, $path, $paths, $text, $textLimited);
    }

    public function inspectArticlePaths(array $paths): array
    {
        $prefixes = [];
        foreach (['fa', 'en'] as $locale) {
            $template = (string) parse_url(route('articles.show', ['locale' => $locale, 'article' => '__article_slug__'], false), PHP_URL_PATH);
            $prefixes[] = substr($template, 0, (int) strrpos($template, '/') + 1);
        }
        $paths = array_values(array_filter($paths, static function (string $path) use ($prefixes): bool {
            foreach ($prefixes as $prefix) {
                $suffix = substr($path, strlen($prefix));
                if (str_starts_with($path, $prefix) && $suffix !== '' && !str_contains($suffix, '/')) {
                    return true;
                }
            }
            return false;
        }));
        $results = [];
        foreach (array_chunk(array_slice($paths, 0, 60), ArticleInternalLinkAudit::LIMIT) as $batch) {
            array_push($results, ...$this->articleAudit->inspect($batch));
        }
        return $results;
    }
}
