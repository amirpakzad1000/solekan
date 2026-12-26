<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Dashboard\Application\DTO\DashboardMetricDto;
use Studiobarg\Dashboard\Domain\Contracts\DashboardMetricProviderInterface;

final class ArticleDashboardMetricProvider implements DashboardMetricProviderInterface
{
    /**
     * @return array<DashboardMetricDto>
     */
    public function getMetrics(): array
    {
        try {
            $total = ArticleModel::query()->count();
            $published = ArticleModel::query()->where('status', 'published')->count();
        } catch (\Throwable) {
            $total = 0;
            $published = 0;
        }

        $isFa = app()->getLocale() === 'fa';
        $label = $isFa ? 'مقالات' : 'Articles';
        $badge = $published > 0
            ? ($isFa ? "{$published} منتشر شده" : "{$published} published")
            : null;

        $route = Route::has('admin.articles.index') ? route('admin.articles.index') : null;

        return [
            new DashboardMetricDto(
                key: 'articles',
                label: $label,
                value: $total,
                icon: 'dw dw-newspaper-1',
                route: $route,
                order: 10,
                badge: $badge
            ),
        ];
    }
}
