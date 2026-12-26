<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Commands;

final class UpdateArticleStatusCommand
{
    public function __construct(
        public readonly string $id,
        public readonly string $status
    ) {
    }
}

