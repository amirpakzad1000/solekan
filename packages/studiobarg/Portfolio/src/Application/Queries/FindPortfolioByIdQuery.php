<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Queries;

use Studiobarg\Common\Application\Bus\QueryInterface;

final class FindPortfolioByIdQuery implements QueryInterface
{
    public function __construct(
        public readonly string $id,
        public readonly bool $withTrashed = false,
    ) {
    }
}
