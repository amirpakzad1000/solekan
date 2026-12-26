<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface;
use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Domain\Events\ArticleCreated;
use Studiobarg\Article\Domain\Events\ArticleDeleted;
use Studiobarg\Article\Domain\Events\ArticlePublished;
use Studiobarg\Article\Domain\Events\ArticleUpdated;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;

/**
 * Event Listener for Article Domain Events
 *
 * Handles domain event side-effects:
 * - Cache invalidation via ArticleCacheManager
 * - Structured logging
 * - Sitemap regeneration
 */
class ArticleEventListener
{
    public function __construct(
        private readonly ?ArticleSlugResolverInterface $slugResolver = null,
        private readonly ?ArticleCacheManager $cacheManager = null,
    ) {
    }

    private function getSlugResolver(): ArticleSlugResolverInterface
    {
        return $this->slugResolver ?? app(ArticleSlugResolverInterface::class);
    }

    private function getCacheManager(): ArticleCacheManager
    {
        return $this->cacheManager ?? app(ArticleCacheManager::class);
    }

    /**
     * Handle article created event
     */
    public function handleArticleCreated(ArticleCreated $event): void
    {
        $slugs = !empty($event->slug) ? [$event->slug] : [];
        $this->getCacheManager()->invalidateArticle($event->articleId, $slugs);

        Log::info('Article created', [
            'article_id' => $event->articleId,
            'title'      => $event->title,
            'locale'     => $event->locale,
            'created_at' => $event->createdAt->format('Y-m-d H:i:s'),
            'slug'       => $event->slug,
            'author_id'  => $event->authorId,
        ]);
    }

    /**
     * Handle article updated event
     */
    public function handleArticleUpdated(ArticleUpdated $event): void
    {
        $articleId = $event->articleId;
        $slugs = !empty($event->slug) ? [$event->slug] : [];
        if (empty($slugs)) {
            $slugs = array_values($this->getSlugResolver()->resolveAllSlugs($articleId));
        }

        $this->getCacheManager()->invalidateArticle($articleId, $slugs);

        Log::info('Article updated', [
            'article_id'     => $articleId,
            'title'          => $event->title,
            'locale'         => $event->locale,
            'changed_fields' => $event->changedFields,
        ]);

        $this->scheduleSitemapRegeneration();
    }

    /**
     * Handle article published event
     */
    public function handleArticlePublished(ArticlePublished $event): void
    {
        $article = $event->article;

        $this->invalidateCaches($article);

        Log::info('Article published', [
            'article_id'    => $article->getId(),
            'slug'          => $this->resolveSlug($article),
            'published_at'  => $article->getPublishedAt()?->format('Y-m-d H:i:s'),
        ]);

        $this->scheduleSitemapRegeneration();
    }

    /**
     * Handle article deleted event
     */
    public function handleArticleDeleted(ArticleDeleted $event): void
    {
        $article = $event->article;

        $this->invalidateCaches($article);

        Log::info('Article deleted', [
            'article_id'    => $article->getId(),
            'slug'          => $this->resolveSlug($article),
            'force_delete'  => $event->isForceDelete(),
        ]);

        $this->scheduleSitemapRegeneration();
    }

    /**
     * Invalidate article-related caches cleanly via ArticleCacheManager
     */
    private function invalidateCaches(Article $article): void
    {
        $articleId = $article->getId();
        if ($articleId === null) {
            return;
        }

        $slugs = $this->getSlugResolver()->resolveAllSlugs((string) $articleId);
        $this->getCacheManager()->invalidateArticle((string) $articleId, array_values($slugs));
    }

    private function scheduleSitemapRegeneration(): void
    {
        if (!class_exists(\Studiobarg\Seo\Infrastructure\Jobs\RegenerateSitemapJob::class)) {
            return;
        }

        try {
            \Studiobarg\Seo\Infrastructure\Jobs\RegenerateSitemapJob::dispatchIfEnabled();
        } catch (\Throwable $e) {
            Log::warning('Sitemap regeneration dispatch skipped: ' . $e->getMessage());
        }
    }

    private function resolveSlug(Article $article): ?string
    {
        $id = $article->getId();
        if ($id === null) {
            return null;
        }

        $locale = (string) (app()->getLocale() ?: 'fa');
        return $this->getSlugResolver()->resolveSlug((string) $id, $locale);
    }
}
