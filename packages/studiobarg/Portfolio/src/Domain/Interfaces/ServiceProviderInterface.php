<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Domain\Interfaces;

interface ServiceProviderInterface
{
    /**
     * @param array<string> $serviceIds
     * @return array<array{id: string, title: string}>
     */
    public function getServicesByIds(array $serviceIds): array;
}
