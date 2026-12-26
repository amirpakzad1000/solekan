<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Commands;

final class UpdateTagCommand
{
    public function __construct(
        public readonly string $tagId,
        public readonly array $translations
    ) {}
}