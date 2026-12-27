<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Listeners;

use Illuminate\Support\Facades\Cache;
use Studiobarg\Portfolio\Domain\Events\PortfolioCreated;
use Studiobarg\Portfolio\Domain\Events\PortfolioDeleted;
use Studiobarg\Portfolio\Domain\Events\PortfolioRestored;
use Studiobarg\Portfolio\Domain\Events\PortfolioStatusChanged;
use Studiobarg\Portfolio\Domain\Events\PortfolioUpdated;

final class InvalidatePortfolioCacheListener
{
    private const MAX_PAGINATED_PAGES = 50;

    public function handle(object $event): void
    {
        $this->clearPaginatedListCache();
        $this->clearPortfolioSpecificCache($event);
    }

    private function clearPaginatedListCache(): void
    {
        for ($page = 1; $page <= self::MAX_PAGINATED_PAGES; $page++) {
            Cache::forget("portfolio.active.list.page.{$page}");
        }
    }

    private function clearPortfolioSpecificCache(object $event): void
    {
        $portfolio = $this->extractPortfolio($event);

        if ($portfolio === null) {
            return;
        }

        $slug = (string) $portfolio->getSlug();
        $id = $portfolio->getId();

        Cache::forget("portfolio.detail.{$slug}");

        if ($id !== null) {
            Cache::forget("portfolio.related.{$id}");
        }
    }

    private function extractPortfolio(object $event): ?\Studiobarg\Portfolio\Domain\Entities\Portfolio
    {
        if (
            $event instanceof PortfolioCreated
            || $event instanceof PortfolioUpdated
            || $event instanceof PortfolioDeleted
            || $event instanceof PortfolioRestored
            || $event instanceof PortfolioStatusChanged
        ) {
            return $event->getPortfolio();
        }

        return null;
    }
}
