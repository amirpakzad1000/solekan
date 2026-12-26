<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Ports;

interface TaggableResolverInterface
{
    public function register(string $alias, string $modelClass): void;

    public function isAllowed(string $type): bool;

    public function resolveModelClass(string $type): ?string;
}
