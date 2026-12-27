<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Contracts;

interface ServiceCommentsQueryInterface
{
    /** Approved public comment tree for one service; null if unavailable. */
    public function forService(string $serviceId, int $page = 1): ?array;
}
