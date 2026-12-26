<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Category\Application\IntegrationEvents\CategoryUpdatedIntegration;
use Studiobarg\Category\Domain\Events\CategoryUpdated;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;

final readonly class HandleCategoryUpdatedSeo
{
    public function __construct(
        private CategorySeoPortInterface $seoPort,
    ) {}

    public function handle(CategoryUpdated|CategoryUpdatedIntegration $event): void
    {
        try {
            $this->seoPort->syncUpdated(
                categoryId: $event->categoryId,
                translations: $event->translations,
            );
        } catch (\Throwable $e) {
            Log::error('[HandleCategoryUpdatedSeo] Failed', [
                'categoryId' => $event->categoryId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
