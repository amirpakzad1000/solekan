<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;

final readonly class HandleCategoryDeletedSlug
{
    public function __construct(
        private CategorySlugPortInterface $slugPort,
    ) {}

    public function handle(CategoryDeleted|CategoryDeletedIntegration $event): void
    {
        $this->slugPort->deleteForCategory((string) $event->categoryId);
    }
}
