<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;

final readonly class SyncCategoryCacheOnDeleted
{
    public function __construct(
        private CategoryCacheInvalidator $cache
    ) {}

    public function handle(CategoryDeleted|CategoryDeletedIntegration $event): void
    {
        $this->cache->invalidateAll();
    }
}
