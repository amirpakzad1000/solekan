<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Events;

use DateTimeImmutable;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class CategoryDeleted
{
    public readonly DateTimeImmutable $occurredAt;

    public function __construct(
        public readonly string $categoryId,
        public readonly Context $context,
        public readonly ?string $parentId = null,
        public readonly bool $isActive = true,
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
