<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Eventing\Contracts\EventBusInterface;
use Studiobarg\Category\Application\IntegrationEvents\CategoryCreatedIntegration;
use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Application\IntegrationEvents\CategoryUpdatedIntegration;
use Studiobarg\Category\Domain\Ports\CategoryEventPublisherInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;

final readonly class EventingCategoryEventPublisher implements CategoryEventPublisherInterface
{
    public function __construct(
        private EventBusInterface $eventBus,
    ) {}

    public function publishCreated(
        string $categoryId,
        Context $context,
        ?string $parentId,
        bool $isActive,
        array $translations,
    ): void {
        $this->eventBus->publish(new CategoryCreatedIntegration(
            categoryId: $categoryId,
            context: $context,
            parentId: $parentId,
            isActive: $isActive,
            translations: $translations,
        ));
    }

    public function publishUpdated(
        string $categoryId,
        Context $context,
        ?string $parentId,
        bool $isActive,
        array $translations,
        array $changes = [],
    ): void {
        $this->eventBus->publish(new CategoryUpdatedIntegration(
            categoryId: $categoryId,
            context: $context,
            parentId: $parentId,
            isActive: $isActive,
            translations: $translations,
            changes: $changes,
        ));
    }

    public function publishDeleted(
        string $categoryId,
        Context $context,
        ?string $parentId,
        bool $isActive,
    ): void {
        $this->eventBus->publish(new CategoryDeletedIntegration(
            categoryId: $categoryId,
            context: $context,
            parentId: $parentId,
            isActive: $isActive,
            translations: [],
        ));
    }
}
