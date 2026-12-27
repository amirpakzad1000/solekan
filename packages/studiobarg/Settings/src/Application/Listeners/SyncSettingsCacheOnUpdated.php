<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\Listeners;

use Studiobarg\Settings\Application\Contracts\SettingCacheInterface;

final readonly class SyncSettingsCacheOnUpdated
{
    public function __construct(
        private SettingCacheInterface $cache
    ) {}

    public function handle(object $event): void
    {
        $this->cache->refresh();
    }
}
