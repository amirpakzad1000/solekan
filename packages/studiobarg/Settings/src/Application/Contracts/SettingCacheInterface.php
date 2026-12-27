<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\Contracts;

interface SettingCacheInterface
{
    public function has(string $key): bool;

    public function get(string $key, mixed $default = null, ?string $locale = null): mixed;

    public function getByGroup(string $group, ?string $locale = null): array;

    public function all(?string $locale = null): array;

    public function forgetKey(string $key): void;

    public function forgetGroup(string $group): void;

    public function refresh(): void;

    public function load(): array;
}
