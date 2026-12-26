<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Events;

final class TagDeleted
{
    public function __construct(
        public readonly string $tagId
    ) {}
}