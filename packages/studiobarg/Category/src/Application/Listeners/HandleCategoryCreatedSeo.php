<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Category\Application\IntegrationEvents\CategoryCreatedIntegration;
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;

final readonly class HandleCategoryCreatedSeo
{
    public function __construct(
        private CategorySeoPortInterface $seoPort,
    ) {}

    public function handle(CategoryCreated|CategoryCreatedIntegration $event): void
    {
        try {
            $this->seoPort->syncCreated(
                categoryId: $event->categoryId,
                translations: $event->translations,
            );
        } catch (\Throwable $e) {
            Log::error('[HandleCategoryCreatedSeo] Failed', [
                'categoryId' => $event->categoryId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
