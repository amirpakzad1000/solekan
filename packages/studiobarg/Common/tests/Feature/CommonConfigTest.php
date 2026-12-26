<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Common\Providers\CommonServiceProvider;
use Tests\TestCase;

final class CommonConfigTest extends TestCase
{
    #[Test]
    public function default_common_config_is_merged(): void
    {
        $this->assertSame(['fa', 'en'], config('common.locales.supported'));
        $this->assertSame(['fa', 'ar'], config('common.locales.rtl'));
        $this->assertSame(['super-admin', 'super admin'], config('common.sidebar.super_admin_roles'));
        $this->assertSame(['super admin', 'Super-Admin'], config('common.sidebar.super_admin_permissions'));
        $this->assertFalse(config('common.notifications.register_routes'));
    }

    #[Test]
    public function notification_route_is_disabled_by_default(): void
    {
        $this->assertFalse(Route::has('notifications.markAllAsRead'));
    }

    #[Test]
    public function publish_tags_are_registered(): void
    {
        $publishes = CommonServiceProvider::$publishes;

        $this->assertArrayHasKey(CommonServiceProvider::class, $publishes);
        $groups = CommonServiceProvider::$publishGroups;

        $this->assertArrayHasKey('common-config', $groups);
        $this->assertArrayHasKey('common-views', $groups);
    }
}
