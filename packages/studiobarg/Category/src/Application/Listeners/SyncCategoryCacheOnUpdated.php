<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Studiobarg\Category\Application\IntegrationEvents\CategoryUpdatedIntegration;
use Studiobarg\Category\Domain\Events\CategoryUpdated;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;

final readonly class SyncCategoryCacheOnUpdated
{
    public function __construct(
        private CategoryCacheInvalidator $cache
    ) {}

    public function handle(CategoryUpdated|CategoryUpdatedIntegration $event): void
    {
        $this->cache->invalidateAll();
    }
}
