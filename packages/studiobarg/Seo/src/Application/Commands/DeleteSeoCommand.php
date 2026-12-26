<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Commands;

final readonly class DeleteSeoCommand
{
    public function __construct(
        public string $id
    ) {
    }
}

