<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Persistence\Eloquent\Services;

use Studiobarg\Article\Application\Services\SeoServiceInterface;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

final class EloquentSeoService implements SeoServiceInterface
{
    public function handleSeo(string $articleId, array $seoData): void
    {
        $article = ArticleModel::findOrFail($articleId);

        if (method_exists($article, 'saveSeo')) {
            $article->saveSeo($seoData);
        }
    }
}

