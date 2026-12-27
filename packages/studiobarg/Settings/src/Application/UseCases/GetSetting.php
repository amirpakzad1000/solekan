<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\UseCases;

use Studiobarg\Settings\Application\Contracts\SettingCacheInterface;

final class GetSetting
{
    public function __construct(
        private readonly SettingCacheInterface $cache
    ) {}

    public function handle(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        $defaults = function_exists('config') ? (array) config('settings.defaults', []) : [];
        $configuredDefault = array_key_exists($key, $defaults) ? $defaults[$key] : $default;

        return $this->cache->get($key, $configuredDefault, $locale);
    }
}
