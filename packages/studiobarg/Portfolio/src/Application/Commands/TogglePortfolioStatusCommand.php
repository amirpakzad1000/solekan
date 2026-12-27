<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Commands;

use Studiobarg\Common\Application\Bus\CommandInterface;

final class TogglePortfolioStatusCommand implements CommandInterface
{
    public function __construct(
        public readonly string $portfolioId,
    ) {}
}
