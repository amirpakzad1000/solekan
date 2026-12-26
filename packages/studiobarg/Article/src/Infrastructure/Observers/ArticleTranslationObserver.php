<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Observers;

use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;

final class ArticleTranslationObserver
{
    public function __construct(
        private readonly ArticleCacheManager $cacheManager
    ) {}

    public function saved(ArticleTranslationModel $translation): void
    {
        $this->evict($translation);
    }

    public function deleted(ArticleTranslationModel $translation): void
    {
        $this->evict($translation);
    }

    public function restored(ArticleTranslationModel $translation): void
    {
        $this->evict($translation);
    }

    private function evict(ArticleTranslationModel $translation): void
    {
        $article = $translation->article ?: ArticleModel::find($translation->article_id);

        if ($article) {
            $slugs = [
                $article->getSlugForLocale('fa'),
                $article->getSlugForLocale('en'),
            ];

            $this->cacheManager->invalidateArticle($article->id, array_filter($slugs));
        } elseif (!empty($translation->article_id)) {
            $this->cacheManager->invalidateArticle($translation->article_id);
        }
    }
}
