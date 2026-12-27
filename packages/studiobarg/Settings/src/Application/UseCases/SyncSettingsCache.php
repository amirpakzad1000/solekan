<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\UseCases;

use Studiobarg\Settings\Application\Contracts\SettingCacheInterface;

final class SyncSettingsCache
{
    public function __construct(
        private readonly SettingCacheInterface $cache
    ) {}

    public function handle(?string $key = null, ?string $group = null): void
    {
        $this->cache->refresh();
    }
}
