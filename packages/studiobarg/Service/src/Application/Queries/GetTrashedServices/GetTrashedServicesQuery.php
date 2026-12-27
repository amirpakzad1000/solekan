<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Queries\GetTrashedServices;

final readonly class GetTrashedServicesQuery
{
    public function __construct(
        public int $perPage = 15,
    ) {}
}
