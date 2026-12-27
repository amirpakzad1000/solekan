<?php

declare(strict_types=1);

use Studiobarg\Settings\Application\UseCases\GetSetting;

if (! function_exists('setting')) {
    /**
     * Get a setting value by key safely (returns default before migrations run or when empty).
     */
    function setting(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        $defaults = function_exists('config') ? (array) config('settings.defaults', []) : [];
        $fallback = array_key_exists($key, $defaults) ? $defaults[$key] : $default;

        try {
            if (! function_exists('app') || ! app()->bound(GetSetting::class)) {
                return $fallback;
            }

            /** @var GetSetting $useCase */
            $useCase = app(GetSetting::class);

            return $useCase->handle($key, $fallback, $locale);
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
