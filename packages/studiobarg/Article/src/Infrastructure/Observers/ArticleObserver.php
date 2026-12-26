<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Observers;

use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;

final class ArticleObserver
{
    public function __construct(
        private readonly ArticleCacheManager $cacheManager
    ) {}

    public function saved(ArticleModel|ArticleTranslationModel $article): void
    {
        $this->evict($article);
    }

    public function deleted(ArticleModel|ArticleTranslationModel $article): void
    {
        $this->evict($article);
    }

    public function restored(ArticleModel|ArticleTranslationModel $article): void
    {
        $this->evict($article);
    }

    private function evict(ArticleModel|ArticleTranslationModel $model): void
    {
        if ($model instanceof ArticleModel) {
            $slugs = [
                $model->getSlugForLocale('fa'),
                $model->getSlugForLocale('en'),
            ];

            $this->cacheManager->invalidateArticle($model->id, array_filter($slugs));
            return;
        }

        $article = $model->article ?: ArticleModel::find($model->article_id);

        if ($article) {
            $slugs = [
                $article->getSlugForLocale('fa'),
                $article->getSlugForLocale('en'),
            ];

            $this->cacheManager->invalidateArticle($article->id, array_filter($slugs));
        } elseif (!empty($model->article_id)) {
            $this->cacheManager->invalidateArticle($model->article_id);
        }
    }
}
