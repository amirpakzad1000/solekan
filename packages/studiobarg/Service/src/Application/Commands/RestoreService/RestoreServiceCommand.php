<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Commands\RestoreService;

final class RestoreServiceCommand
{
    public function __construct(
        public readonly string $serviceId,
    ) {}
}
