<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Events;

use DateTimeImmutable;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class CategoryUpdated
{
    public readonly DateTimeImmutable $occurredAt;

    /**
     * @param array<string, mixed> $changes
     * @param array<string, array<string, mixed>> $translations
     */
    public function __construct(
        public readonly string $categoryId,
        public readonly Context $context,
        public readonly ?string $parentId,
        public readonly bool $isActive,
        public readonly array $translations = [],
        public readonly array $changes = [],
        ?DateTimeImmutable $occurredAt = null,
    ) {
        $this->occurredAt = $occurredAt ?? new DateTimeImmutable();
    }

    public function getCategoryId(): string
    {
        return $this->categoryId;
    }

    public function getContext(): Context
    {
        return $this->context;
    }

    /**
     * @return array<string, mixed>
     */
    public function getChanges(): array
    {
        return $this->changes;
    }
}
