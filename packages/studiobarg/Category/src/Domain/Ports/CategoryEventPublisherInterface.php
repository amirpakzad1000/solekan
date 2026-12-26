<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Ports;

use Studiobarg\Category\Domain\ValueObjects\Context;

interface CategoryEventPublisherInterface
{
    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function publishCreated(
        string $categoryId,
        Context $context,
        ?string $parentId,
        bool $isActive,
        array $translations,
    ): void;

    /**
     * @param array<string, array<string, mixed>> $translations
     * @param array<string, mixed> $changes
     */
    public function publishUpdated(
        string $categoryId,
        Context $context,
        ?string $parentId,
        bool $isActive,
        array $translations,
        array $changes = [],
    ): void;

    public function publishDeleted(
        string $categoryId,
        Context $context,
        ?string $parentId,
        bool $isActive,
    ): void;
}
