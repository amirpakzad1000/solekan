<?php

namespace Studiobarg\Article\Infrastructure\Providers;

use Studiobarg\Article\Domain\Interfaces\ArticleFaqProvider;
use Studiobarg\Article\Domain\Interfaces\SpecialOfferProvider;
use Studiobarg\Article\Domain\Interfaces\PortfolioProvider;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;

class ArticleProvider implements 
    ArticleFaqProvider,
    SpecialOfferProvider,
    PortfolioProvider
{
    public function getFaqs(string $articleId, ?string $locale = null): array
    {
        $items = app(\Studiobarg\Article\Application\Services\ArticleFaqs::class)
            ->items($articleId, $locale ?? app()->getLocale() ?: 'fa');
        return array_map(static fn (array $item) => (object) $item, $items);
    }

    public function getOffersForArticle(string $articleId): array
    {
        return [];
    }

    public function getPortfoliosByCategory(string $categoryId, int $limit = 6): array
    {
        if (!config('article.host_content_links', false) || !class_exists(PortfolioModel::class)
            || !\Illuminate\Support\Facades\Schema::hasTable('portfolios')) {
            return [];
        }

        try {
            return PortfolioModel::query()
                ->where('category_id', $categoryId)
                ->where('status', true)
                ->take($limit)
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Portfolio module integration failed', [
                'category_id' => $categoryId,
                'error' => $e->getMessage()
            ]);
        }

        return [];
    }
}

