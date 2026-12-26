<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Commands;

final class DeleteArticleCommand
{
    public function __construct(
        public readonly string $id
    ) {
    }
}

