<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Studiobarg\Category\Application\IntegrationEvents\CategoryCreatedIntegration;
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;

final readonly class SyncCategoryCacheOnCreated
{
    public function __construct(
        private CategoryCacheInvalidator $cache
    ) {}

    public function handle(CategoryCreated|CategoryCreatedIntegration $event): void
    {
        $this->cache->invalidateAll();
    }
}
