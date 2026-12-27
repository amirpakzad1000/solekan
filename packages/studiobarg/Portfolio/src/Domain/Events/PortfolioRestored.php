<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Domain\Events;

use Studiobarg\Portfolio\Domain\Entities\Portfolio;

class PortfolioRestored
{
    public function __construct(
        private Portfolio $portfolio
    ) {}

    public function getPortfolio(): Portfolio
    {
        return $this->portfolio;
    }
}
