<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Queries;

use Studiobarg\Common\Application\Bus\QueryInterface;

final class GetRelatedPortfoliosQuery implements QueryInterface
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly int $limit = 6,
    ) {
    }
}
