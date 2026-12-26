<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Commands;

final class DeleteTagCommand
{
    public function __construct(
        public readonly string $tagId
    ) {}
}