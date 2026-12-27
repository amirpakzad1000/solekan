<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Services;

interface TeamCacheManagerInterface
{
    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function remember(string $key, int $ttlSeconds, callable $callback): mixed;

    public function forget(string $key): void;

    public function flushTeamCache(): void;
}
