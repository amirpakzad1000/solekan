<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Tests\Unit;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Infrastructure\Cache\SettingCacheService;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;
use Tests\TestCase;

final class SettingCacheServiceTest extends TestCase
{
    use DatabaseMigrations;

    public function test_it_returns_fallback_without_poisoning_cache_when_missing(): void
    {
        Cache::flush();
        $service = new SettingCacheService();

        self::assertSame('fallback-a', $service->get('non_existent_key', 'fallback-a', 'fa'));
        self::assertSame('fallback-b', $service->get('non_existent_key', 'fallback-b', 'fa'));
        self::assertFalse($service->has('non_existent_key'));
    }

    public function test_it_caches_and_invalidates_keys_and_groups_without_cache_tags(): void
    {
        Cache::flush();

        SettingModel::create([
            'group' => 'general',
            'key' => 'site_name',
            'type' => SettingType::TEXT->value,
            'is_translatable' => true,
            'payload' => ['fa' => 'استودیو برگ', 'en' => 'Studio Barg'],
        ]);

        $service = new SettingCacheService();
        self::assertSame('Studio Barg', $service->get('site_name', null, 'en'));
        self::assertSame('استودیو برگ', $service->get('site_name', null, 'fa'));

        SettingModel::where('key', 'site_name')->update([
            'payload' => ['fa' => 'نام جدید', 'en' => 'New Name'],
        ]);

        // Still cached before invalidation
        self::assertSame('Studio Barg', $service->get('site_name', null, 'en'));

        $service->forgetKey('site_name');
        $service->forgetGroup('general');

        self::assertSame('New Name', $service->get('site_name', null, 'en'));
        self::assertSame('نام جدید', $service->get('site_name', null, 'fa'));
    }

    public function test_setting_helper_returns_default_safely_before_migrations_run(): void
    {
        Schema::dropIfExists('settings');

        self::assertSame('safe-default', setting('site_name', 'safe-default', 'en'));
    }
}
