<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;

final readonly class HandleCategoryDeletedSeo
{
    public function __construct(
        private CategorySeoPortInterface $seoPort,
    ) {}

    public function handle(CategoryDeleted|CategoryDeletedIntegration $event): void
    {
        try {
            $this->seoPort->deleteForCategory($event->categoryId);
        } catch (\Throwable $e) {
            Log::error('[HandleCategoryDeletedSeo] Failed', [
                'categoryId' => $event->categoryId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
