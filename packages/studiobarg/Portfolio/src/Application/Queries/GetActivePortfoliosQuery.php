<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Queries;

use Studiobarg\Common\Application\Bus\QueryInterface;

final class GetActivePortfoliosQuery implements QueryInterface
{
    public function __construct(
        public readonly int $page = 1,
        public readonly int $perPage = 12,
    ) {
    }
}
