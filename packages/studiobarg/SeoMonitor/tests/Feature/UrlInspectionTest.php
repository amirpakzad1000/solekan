<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;
use Studiobarg\SeoMonitor\Application\DTOs\UrlInspectionResult;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;
use Studiobarg\SeoMonitor\Application\Services\UrlInspectionService;
use Studiobarg\SeoMonitor\Application\Services\UrlInspectionSettings;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorEventPublisherInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\Ports\UrlInspectionPortInterface;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\InMemorySeoMonitorSourceRegistry;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\NullAlertEventPublisher;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class UrlInspectionTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://example.com/article';
    private InspectionApiFake $fake;
    private UrlInspectionSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'seo-monitor.search_console.enabled' => true,
            'seo-monitor.search_console.property' => 'sc-domain:example.com',
            'seo-monitor.search_console.inspection.enabled' => true,
            'seo-monitor.search_console.inspection.daily_limit' => 50,
            'seo-monitor.search_console.inspection.batch_size' => 20,
            'seo.sitemap.auto_regenerate.enabled' => false,
        ]);
        $this->fake = new InspectionApiFake();
        $this->app->instance(UrlInspectionPortInterface::class, $this->fake);
        $this->app->instance(SeoMonitorEventPublisherInterface::class, new NullAlertEventPublisher());
        $registry = new InMemorySeoMonitorSourceRegistry();
        $registry->register(new AuditableContentSource('article', 'Articles'));
        $this->app->instance(SeoMonitorSourceRegistryInterface::class, $registry);
        $this->settings = app(UrlInspectionSettings::class);
    }

    public function test_url_property_boundary_and_local_urls_are_rejected(): void
    {
        $this->assertTrue($this->settings->allows(self::URL));
        $this->assertTrue($this->settings->allows('https://blog.example.com/a'));
        foreach ([
            'https://notexample.com/a', 'https://example.com.attacker.net/a',
            'http://studiobarg.test/a', 'http://127.0.0.1/a',
            'https://example.com@attacker.net/a', 'https://example.com/a#fragment',
            'https://example.com:8080/a',
        ] as $url) {
            $this->assertFalse($this->settings->allows($url), $url);
        }
        config(['seo-monitor.search_console.property' => 'https://example.com/blog/']);
        $this->assertTrue($this->settings->allows('https://example.com/blog/a'));
        $this->assertFalse($this->settings->allows('https://example.com/blogger/a'));
        $this->assertFalse($this->settings->allows('http://example.com/blog/a'));
        $this->assertFalse($this->settings->allows('https://example.com/blog/../other'));
    }

    public function test_discovery_uses_existing_sources_without_api_and_skips_non_indexable_urls(): void
    {
        $this->records([
            $this->record(self::URL),
            $this->record(self::URL),
            $this->record('https://example.com/draft', false),
            $this->record('http://studiobarg.test/article'),
            $this->record('https://outside.example.net/a'),
            $this->record('https://example.com/alternate', true, self::URL),
        ]);
        $service = app(UrlInspectionService::class);
        $this->assertSame(1, $service->discover());
        $this->assertSame([self::URL], $service->dueUrls(20));
        $this->assertSame(0, $this->fake->calls);
        $this->assertDatabaseHas('seo_gsc_inspections', ['url' => self::URL, 'managed' => true, 'status' => null]);

        $service->inspect(self::URL);
        $this->assertSame([], $service->dueUrls(20));
        $this->assertSame(1, $this->fake->calls);
        $this->assertDatabaseHas('seo_gsc_inspections', ['url' => self::URL, 'status' => 'indexed']);
    }

    public function test_batch_respects_daily_budget_across_command_runs(): void
    {
        config(['seo-monitor.search_console.inspection.daily_limit' => 1]);
        $this->records([$this->record(self::URL), $this->record('https://example.com/another')]);
        $this->artisan('seo-monitor:gsc:inspect', ['--batch' => true, '--limit' => 10])->assertSuccessful();
        $this->assertSame(1, $this->fake->calls);
        $this->assertSame(1, DB::table('seo_gsc_inspections')->whereNotNull('checked_at')->count());
        $this->assertSame(2, DB::table('seo_gsc_inspections')->where('managed', true)->count());
        $this->artisan('seo-monitor:gsc:inspect', ['--batch' => true])->assertSuccessful();
        $this->assertSame(1, $this->fake->calls);
    }

    public function test_alerts_are_created_on_new_managed_issues_not_on_every_scan_or_manual_url(): void
    {
        $this->records([$this->record(self::URL)]);
        $service = app(UrlInspectionService::class);
        $service->discover();
        $this->fake->verdict = 'NEUTRAL';
        $this->fake->canonical = 'https://example.com/other';
        $service->inspect(self::URL);
        $this->assertSame(2, DB::table('seo_monitor_alerts')->whereIn('type', ['google_index_exclusion', 'google_canonical_mismatch'])->count());
        $this->allowRecheck();
        $service->discover();
        $service->inspect(self::URL);
        $this->assertSame(2, DB::table('seo_monitor_alerts')->whereIn('type', ['google_index_exclusion', 'google_canonical_mismatch'])->count());

        $this->allowRecheck();
        $this->fake->verdict = 'VERDICT_UNSPECIFIED';
        $this->fake->canonical = null;
        $service->inspect(self::URL);
        $this->assertDatabaseHas('seo_gsc_inspections', ['url' => self::URL, 'status' => 'unknown', 'alert_mask' => 3]);
        $this->allowRecheck();
        $this->fake->verdict = 'PASS';
        $this->fake->canonical = self::URL;
        $service->inspect(self::URL);
        $this->assertDatabaseHas('seo_gsc_inspections', ['url' => self::URL, 'alert_mask' => 0]);

        $this->allowRecheck();
        $this->fake->verdict = 'FAIL';
        $this->fake->canonical = self::URL;
        $service->inspect(self::URL);
        $this->assertSame(2, DB::table('seo_monitor_alerts')->where('type', 'google_index_exclusion')->count());
        $service->inspect('https://example.com/manual');
        $this->assertSame(2, DB::table('seo_monitor_alerts')->where('type', 'google_index_exclusion')->count());
    }

    public function test_failure_preserves_successful_snapshot_and_consumes_local_budget(): void
    {
        config(['seo-monitor.search_console.inspection.daily_limit' => 2]);
        $service = app(UrlInspectionService::class);
        $service->inspect(self::URL);
        $before = DB::table('seo_gsc_inspections')->where('url', self::URL)->first();
        try {
            $service->inspect(self::URL);
            $this->fail('Cooldown must protect the URL.');
        } catch (SearchConsoleException) {
            $this->assertSame(1, $this->fake->calls);
        }

        $this->allowRecheck();
        $this->fake->fail = true;
        try {
            $service->inspect(self::URL);
            $this->fail('Expected API failure.');
        } catch (SearchConsoleException) {
            $after = DB::table('seo_gsc_inspections')->where('url', self::URL)->first();
            $this->assertSame('indexed', $after->status);
            $this->assertSame($before->checked_at, $after->checked_at);
            $this->assertSame('request_failed', $after->last_error);
        }
        $this->assertSame(0, $service->remaining());
        try {
            $service->inspect('https://example.com/other');
            $this->fail('Budget must prevent further requests.');
        } catch (SearchConsoleException) {
            $this->assertSame(2, $this->fake->calls);
            $this->assertDatabaseMissing('seo_gsc_inspections', ['url' => 'https://example.com/other']);
        }
        config(['seo-monitor.search_console.property' => 'sc-domain:other.example.com']);
        $this->assertSame(2, $service->remaining());
        $this->assertSame(0, $service->report(null, null)['stats']['indexed']);
    }

    public function test_disabled_and_invalid_urls_never_call_the_api(): void
    {
        $service = app(UrlInspectionService::class);
        foreach (['http://studiobarg.test/a', 'https://outside.example.org/a'] as $url) {
            try {
                $service->inspect($url);
                $this->fail('Invalid URL must be rejected.');
            } catch (SearchConsoleException) {
                $this->assertSame(0, $this->fake->calls);
            }
        }

        config(['seo-monitor.search_console.inspection.enabled' => false]);
        $this->artisan('seo-monitor:gsc:inspect', ['url' => self::URL])->assertFailed();
        $this->assertSame(0, $this->fake->calls);
        $this->assertSame(0, DB::table('seo_gsc_inspections')->count());
    }

    public function test_admin_read_and_write_permissions_and_get_without_api_calls(): void
    {
        $this->withoutVite();
        config(['auth.providers.users.model' => UserModel::class, 'auth.defaults.guard' => 'web']);
        $this->seed(RolePermissionTableSeeder::class);
        $user = UserModel::factory()->create();
        $user->assignRole('author');
        $route = route('admin.seo-monitor.url-inspection');

        $this->actingAs($user)->get($route)->assertForbidden();
        $this->post($route, ['url' => self::URL])->assertForbidden();
        $this->assertSame(0, $this->fake->calls);

        $manager = UserModel::factory()->create();
        $manager->assignRole('author');
        $manager->givePermissionTo('manage-seo-monitor');
        $this->actingAs($manager)->get($route)->assertOk()->assertViewHas('state', 'ready');
        $this->assertSame(0, $this->fake->calls);
        $this->post($route, ['url' => self::URL])->assertRedirect()->assertSessionHas('inspection_success');
        $this->assertSame(1, $this->fake->calls);
    }

    public function test_missing_google_index_result_is_not_interpreted_as_exclusion(): void
    {
        $this->expectException(SearchConsoleException::class);
        UrlInspectionResult::fromGoogle(['inspectionResult' => []]);
    }

    private function records(array $records): void
    {
        $port = $this->mock(SeoMonitorSeoPortInterface::class);
        $port->shouldReceive('findForAudit')->with('article')->andReturn($records);
    }

    private function allowRecheck(): void
    {
        DB::table('seo_gsc_inspections')->where('url', self::URL)->update(['last_attempted_at' => now()->subMinutes(16)]);
    }

    private function record(string $url, bool $index = true, ?string $canonical = null): AuditableSeoRecord
    {
        return new AuditableSeoRecord(
            slug: '/article', context: 'article', canonical: $canonical ?? $url,
            shouldIndex: $index, shouldIncludeInSitemap: $index, expectedCanonical: $url,
        );
    }
}

final class InspectionApiFake implements UrlInspectionPortInterface
{
    public int $calls = 0;
    public bool $fail = false;
    public string $verdict = 'PASS';
    public ?string $canonical = 'https://example.com/article';

    public function inspect(string $property, string $url): UrlInspectionResult
    {
        $this->calls++;
        if ($this->fail) {
            throw new SearchConsoleException('Simulated inspection error.');
        }
        return UrlInspectionResult::fromGoogle(['inspectionResult' => ['indexStatusResult' => [
            'verdict' => $this->verdict, 'coverageState' => 'Example test response',
            'googleCanonical' => $this->canonical, 'userCanonical' => $url,
            'lastCrawlTime' => '2026-12-01T10:00:00Z', 'indexingState' => 'INDEXING_ALLOWED',
        ]]]);
    }
}
