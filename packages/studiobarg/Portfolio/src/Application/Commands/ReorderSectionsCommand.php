<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Commands;

use Studiobarg\Common\Application\Bus\CommandInterface;

final class ReorderSectionsCommand implements CommandInterface
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly array $orderedSectionIds,
    ) {}
}
