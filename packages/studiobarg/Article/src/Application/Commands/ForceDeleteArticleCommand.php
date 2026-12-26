<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Commands;

final class ForceDeleteArticleCommand
{
    public function __construct(
        public readonly string $id
    ) {
    }
}

