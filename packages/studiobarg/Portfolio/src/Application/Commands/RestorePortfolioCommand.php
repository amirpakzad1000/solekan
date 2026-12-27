<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Commands;

use Studiobarg\Common\Application\Bus\CommandInterface;

final class RestorePortfolioCommand implements CommandInterface
{
    public function __construct(
        public readonly string $portfolioId,
    ) {}
}
