<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Commands\DeleteService;

final class DeleteServiceCommand
{
    public function __construct(
        public readonly string $serviceId,
        public readonly bool   $forceDelete = false,
    ) {}
}
