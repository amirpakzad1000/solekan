<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;
use Studiobarg\Category\Infrastructure\Repositories\CategoryTranslationRepository;

final readonly class SyncCategoryTranslationOnDeleted
{
    public function __construct(
        private CategoryTranslationRepository $translations,
        private CategoryCacheInvalidator $cache,
    ) {}

    public function handle(CategoryDeletedIntegration $event): void
    {
        $this->translations->deleteForCategory($event->categoryId);
        $this->cache->invalidateContext($event->context);
        $this->cache->invalidateCategory($event->categoryId);
    }
}
