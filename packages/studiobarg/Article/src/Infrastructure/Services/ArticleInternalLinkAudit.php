<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Services;

use Illuminate\Support\Str;
use Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

/**
 * Read-only, bounded check of known article detail links against the routing
 * slug resolver and public article state. This is not an HTTP/redirect crawler.
 */
final class ArticleInternalLinkAudit
{
    public const LIMIT = 20;

    public function __construct(private readonly ArticleSlugResolverInterface $slugs) {}

    /** @param list<string> $paths
     * @return list<array{path:string,state:string}>
     */
    public function inspect(array $paths): array
    {
        $targets = [];
        $prefixes = [];
        foreach (['fa', 'en'] as $locale) {
            if (!\Illuminate\Support\Facades\Route::has('articles.show')) {
                break;
            }
            $template = (string) parse_url(route('articles.show', ['locale' => $locale, 'article' => '__article_slug__'], false), PHP_URL_PATH);
            $prefixes[$locale] = substr($template, 0, (int) strrpos($template, '/') + 1);
        }

        foreach (array_slice(array_values(array_unique($paths)), 0, self::LIMIT) as $path) {
            $target = ['path' => $path, 'state' => 'unchecked', 'id' => null, 'locale' => null];
            foreach ($prefixes as $locale => $prefix) {
                if (!str_starts_with($path, $prefix)) {
                    continue;
                }
                $slug = substr($path, strlen($prefix));
                if ($slug === '' || str_contains($slug, '/') || in_array($slug, ['rss.xml', 'sitemap.xml', 'search', 'author', 'category', 'tag', 'archive'], true)) {
                    continue;
                }
                $target['locale'] = $locale;
                $target['id'] = Str::isUuid($slug) ? $slug : $this->slugs->findArticleIdBySlug($slug, $locale);
                // Old SEO aliases/redirects may still work; unresolved is not a proven 404.
                $target['state'] = 'unresolved';
                break;
            }
            $targets[] = $target;
        }

        $ids = array_values(array_unique(array_filter(array_column($targets, 'id'))));
        $articles = $ids === [] ? collect() : ArticleModel::query()->with('translations')->whereIn('id', $ids)->get()->keyBy('id');

        return array_map(static function (array $target) use ($articles): array {
            $article = $target['id'] ? $articles->get($target['id']) : null;
            if ($article) {
                $translation = $article->translationForLocale($target['locale']);
                $public = $article->status === 'published' && $article->published_at
                    && !$article->published_at->isFuture() && !$article->scheduled_at?->isFuture()
                    && $translation?->translation_status === 'ready' && filled($translation?->title);
                $target['state'] = $public ? 'public' : 'not_public';
            }

            return ['path' => $target['path'], 'state' => $target['state']];
        }, $targets);
    }
}
