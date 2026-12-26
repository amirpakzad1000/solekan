<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Events;

use DateTimeImmutable;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class CategoryCreated
{
    public readonly DateTimeImmutable $occurredAt;

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function __construct(
        public readonly string $categoryId,
        public readonly Context $context,
        public readonly ?string $parentId,
        public readonly bool $isActive,
        public readonly array $translations = [],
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
}
