<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Ports\CategoryMediaPortInterface;

final readonly class HandleCategoryDeletedMedia
{
    public function __construct(
        private CategoryMediaPortInterface $mediaPort,
    ) {}

    public function handle(CategoryDeleted|CategoryDeletedIntegration $event): void
    {
        try {
            $this->mediaPort->deleteForCategory($event->categoryId);
        } catch (\Throwable $e) {
            Log::error('[HandleCategoryDeletedMedia] Failed', [
                'categoryId' => $event->categoryId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
