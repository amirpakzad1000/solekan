<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

interface SearchConsolePortInterface
{
    public function verify(string $property): void;

    /** @return list<array<string, mixed>> */
    public function query(string $property, array $parameters): array;
}
