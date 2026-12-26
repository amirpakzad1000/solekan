<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Studiobarg\Category\Application\IntegrationEvents\CategoryUpdatedIntegration;
use Studiobarg\Category\Domain\Events\CategoryUpdated;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;

final readonly class HandleCategoryUpdatedSlug
{
    public function __construct(
        private CategorySlugPortInterface $slugPort,
    ) {}

    public function handle(CategoryUpdated|CategoryUpdatedIntegration $event): void
    {
        $this->slugPort->syncUpdated(
            categoryId: (string) $event->categoryId,
            translations: $event->translations,
            oldTranslations: [],
        );
    }
}
