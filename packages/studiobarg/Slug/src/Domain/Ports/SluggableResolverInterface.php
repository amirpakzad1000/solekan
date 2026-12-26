<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Ports;

interface SluggableResolverInterface
{
    public function register(string $alias, string $pattern, ?string $modelClass = null): void;

    public function isAllowed(string $alias): bool;

    public function resolvePattern(string $alias): string;
}
