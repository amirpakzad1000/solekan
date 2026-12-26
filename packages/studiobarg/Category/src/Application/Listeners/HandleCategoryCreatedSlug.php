<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Listeners;

use Studiobarg\Category\Application\IntegrationEvents\CategoryCreatedIntegration;
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;

final readonly class HandleCategoryCreatedSlug
{
    public function __construct(
        private CategorySlugPortInterface $slugPort,
    ) {}

    public function handle(CategoryCreated|CategoryCreatedIntegration $event): void
    {
        $this->slugPort->syncCreated(
            categoryId: (string) $event->categoryId,
            translations: $event->translations,
        );
    }
}
