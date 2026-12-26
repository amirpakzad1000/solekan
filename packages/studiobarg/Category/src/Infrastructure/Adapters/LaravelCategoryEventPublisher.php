<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Events\CategoryUpdated;
use Studiobarg\Category\Domain\Ports\CategoryEventPublisherInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;

final readonly class LaravelCategoryEventPublisher implements CategoryEventPublisherInterface
{
    public function __construct(
        private Dispatcher $dispatcher,
    ) {}

    public function publishCreated(
        string $categoryId,
        Context $context,
        ?string $parentId,
        bool $isActive,
        array $translations,
    ): void {
        $this->dispatcher->dispatch(new CategoryCreated(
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
        $this->dispatcher->dispatch(new CategoryUpdated(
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
        $this->dispatcher->dispatch(new CategoryDeleted(
            categoryId: $categoryId,
            context: $context,
            parentId: $parentId,
            isActive: $isActive,
        ));
    }
}
