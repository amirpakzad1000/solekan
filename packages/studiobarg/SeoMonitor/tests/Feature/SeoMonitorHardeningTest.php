<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class SeoMonitorHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithPermissions(array $permissions = [], ?string $role = null): UserModel
    {
        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');

        $user = UserModel::factory()->create();

        if ($role !== null) {
            RoleModel::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
            $user->assignRole($role);
        }

        foreach ($permissions as $permission) {
            PermissionModel::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    #[Test]
    public function guest_is_denied_access_to_all_seo_monitor_routes(): void
    {
        $this->get(route('admin.seo-monitor.index'))->assertRedirect();
        $this->get(route('admin.seo-monitor.alerts'))->assertRedirect();
        $this->post(route('admin.seo-monitor.scan'))->assertRedirect();
        $this->post(route('admin.seo-monitor.clear-cache'))->assertRedirect();
    }

    #[Test]
    public function regular_user_without_permission_is_forbidden_fail_closed(): void
    {
        $user = $this->createUserWithPermissions();

        $this->actingAs($user, 'web')->get(route('admin.seo-monitor.index'))->assertForbidden();
        $this->actingAs($user, 'web')->get(route('admin.seo-monitor.alerts'))->assertForbidden();
        $this->actingAs($user, 'web')->post(route('admin.seo-monitor.scan'))->assertForbidden();
        $this->actingAs($user, 'web')->post(route('admin.seo-monitor.clear-cache'))->assertForbidden();
    }

    #[Test]
    public function permitted_admin_can_view_dashboard_alerts_trigger_scan_and_clear_cache(): void
    {
        $admin = $this->createUserWithPermissions(['manage-seo-monitor'], 'admin');

        $this->actingAs($admin, 'web')
            ->get(route('admin.seo-monitor.index'))
            ->assertOk();

        $this->actingAs($admin, 'web')
            ->get(route('admin.seo-monitor.alerts', ['limit' => 999999]))
            ->assertOk();

        $this->actingAs($admin, 'web')
            ->post(route('admin.seo-monitor.scan'))
            ->assertRedirect(route('admin.seo-monitor.index'));

        $this->actingAs($admin, 'web')
            ->post(route('admin.seo-monitor.clear-cache'))
            ->assertRedirect(route('admin.seo-monitor.index'));
    }

    #[Test]
    public function blade_views_escape_alert_messages_and_metadata_against_xss(): void
    {
        $admin = $this->createUserWithPermissions(['manage-seo-monitor'], 'admin');

        /** @var AlertRepositoryInterface $repo */
        $repo = app(AlertRepositoryInterface::class);
        $repo->save(Alert::create(
            id: 'xss-alert-1',
            type: AlertType::INVALID_JSONLD,
            severity: AlertSeverity::HIGH,
            message: '<script>alert("xss")</script>',
            metadata: ['slug' => '<img src=x onerror=alert(1)>'],
            seoableType: 'Service',
            seoableId: '123',
        ));

        $indexResponse = $this->actingAs($admin, 'web')->get(route('admin.seo-monitor.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSee('<script>alert("xss")</script>', false);
        $indexResponse->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        $alertsResponse = $this->actingAs($admin, 'web')->get(route('admin.seo-monitor.alerts'));
        $alertsResponse->assertOk();
        $alertsResponse->assertDontSee('<img src=x onerror=alert(1)>', false);
        $alertsResponse->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    #[Test]
    public function package_registers_host_sources_and_runs_with_array_cache_and_portable_schema(): void
    {
        $this->assertTrue(Schema::hasTable('seo_monitor_alerts'));
        $this->assertTrue(Schema::hasColumns('seo_monitor_alerts', ['id', 'seoable_type', 'seoable_id', 'type', 'severity']));

        $registry = app(SeoMonitorSourceRegistryInterface::class);
        $this->assertNotNull($registry->get('service'));
        $this->assertNotNull($registry->get('portfolio'));
        $this->assertNotNull($registry->get('article'));
        $this->assertNotNull($registry->get('category'));
        $this->assertNotNull($registry->get('tag'));
        $this->assertNotNull($registry->get('page'));
        $this->assertNotNull($registry->get('team'));

        $this->assertInstanceOf(SeoMonitorSeoPortInterface::class, app(SeoMonitorSeoPortInterface::class));

        config()->set('cache.default', 'array');
        $admin = $this->createUserWithPermissions(['manage-seo-monitor'], 'admin');
        $this->actingAs($admin, 'web')->post(route('admin.seo-monitor.scan'))->assertRedirect();

        $cacheKey = config('seo-monitor.cache.prefix', 'seo_monitor') . '.' . config('seo-monitor.cache.last_scan_key', 'last_scan');
        $this->assertNotNull(Cache::get($cacheKey));
    }

    #[Test]
    public function dashboard_handles_persian_utf8_slugs_malformed_canonical_rows_and_all_module_counts(): void
    {
        config()->set('app.url', '');
        config()->set('cache.default', 'array');
        Cache::flush();

        $records = [
            ['id' => 'seo-art-1', 'model_id' => 'art-1', 'model_type' => 'Article', 'context' => 'article', 'slug' => 'طراحی-سایت-فروشگاهی', 'canonical' => null],
            ['id' => 'seo-svc-1', 'model_id' => 'svc-1', 'model_type' => 'Service', 'context' => 'service', 'slug' => 'سئو-سایت', 'canonical' => 'not-a-valid-url'],
            ['id' => 'seo-prt-1', 'model_id' => 'prt-1', 'model_type' => 'Portfolio', 'context' => 'portfolio', 'slug' => 'پروژه-برگ', 'canonical' => null],
            ['id' => 'seo-cat-1', 'model_id' => 'cat-1', 'model_type' => 'Category', 'context' => 'category', 'slug' => 'دسته-سئو', 'canonical' => null],
            ['id' => 'seo-tag-1', 'model_id' => 'tag-1', 'model_type' => 'Tag', 'context' => 'tag', 'slug' => 'برچسب-سئو', 'canonical' => null],
            ['id' => 'seo-pg-1', 'model_id' => 'pg-1', 'model_type' => 'Page', 'context' => 'page', 'slug' => 'درباره-ما', 'canonical' => null],
            ['id' => 'seo-tm-1', 'model_id' => 'tm-1', 'model_type' => 'Team', 'context' => 'team', 'slug' => 'علی-محمدی', 'canonical' => null],
        ];

        foreach ($records as $row) {
            EloquentSeoMeta::create([
                'id' => $row['id'],
                'model_id' => $row['model_id'],
                'model_type' => $row['model_type'],
                'context' => $row['context'],
                'slug' => $row['slug'],
                'canonical' => $row['canonical'],
                'robots' => 'index,follow',
                'is_active' => true,
            ]);
        }

        $admin = $this->createUserWithPermissions(['manage-seo-monitor'], 'admin');

        $response = $this->actingAs($admin, 'web')->get(route('admin.seo-monitor.index'));

        $response->assertOk();
        $response->assertSee('vendor/seo-monitor/apexcharts.min.js', false);
        $response->assertSee("renderRadial('seo-score-canonical'", false);
        $response->assertSee('مقالات');
        $response->assertSee('خدمات');
        $response->assertSee('نمونه‌کارها');
        $response->assertSee('دسته‌بندی‌ها');
        $response->assertSee('برچسب‌ها');
        $response->assertSee('برگه‌ها');
        $response->assertSee('اعضای تیم');
    }
}
