<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Category\Application\IntegrationEvents\CategoryUpdatedIntegration;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;
use Studiobarg\Category\Infrastructure\Repositories\CategoryTranslationRepository;

final readonly class SyncCategoryTranslationOnUpdated
{
    public function __construct(
        private CategoryTranslationRepository $translations,
        private CategoryCacheInvalidator $cache,
    ) {}

    public function handle(CategoryUpdatedIntegration $event): void
    {
        Log::info('[SyncCategoryTranslationOnUpdated] triggered', [
            'category_id' => $event->categoryId,
        ]);

        foreach ($event->translations as $locale => $fields) {
            if (! is_string($locale) || ! is_array($fields)) {
                continue;
            }

            $this->translations->upsert(
                categoryId: $event->categoryId,
                locale: $locale,
                fields: $fields,
            );

            $this->cache->invalidateLocale($locale);
        }

        $this->cache->invalidateContext($event->context);
        $this->cache->invalidateCategory($event->categoryId);

        if ($event->parentId) {
            $this->cache->invalidateParent($event->parentId);
        }
    }
}
