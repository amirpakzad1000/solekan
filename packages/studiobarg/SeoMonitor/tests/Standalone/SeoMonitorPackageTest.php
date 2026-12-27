<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Standalone;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;
use Studiobarg\SeoMonitor\Application\Services\CrawlUrlPolicy;
use Studiobarg\SeoMonitor\Application\Services\SeoMonitoringService;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Events\SeoAlertRaised;
use Studiobarg\SeoMonitor\Domain\Ports\ContextualLinkSourceInterface;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlSeedSourceInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;
use Tests\TestCase;

final class SeoMonitorPackageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (is_dir(base_path('modules/studiobarg'))) {
            self::markTestSkipped('Isolated package fixture only.');
        }
    }

    public function test_no_optional_modules_or_automatic_services_are_required(): void
    {
        self::assertFalse(interface_exists(\Eventing\Contracts\EventBusInterface::class));
        self::assertFalse(class_exists(\Studiobarg\Seo\Application\Services\SeoReadModelBuilder::class));
        self::assertFalse(class_exists(\Studiobarg\Article\Application\Services\ArticleBodyInspector::class));
        self::assertFalse(class_exists(\Google\Auth\Credentials\ServiceAccountCredentials::class));
        self::assertFalse(Route::has('admin.seo-monitor.index'));
        foreach (app(Schedule::class)->events() as $event) {
            self::assertStringNotContainsString('seo-monitor:', (string) $event->command);
        }
        self::assertSame(1, Artisan::call('seo-monitor:gsc:sync', ['--check' => true]));
        self::assertStringContainsString('disabled', Artisan::output());
        $this->expectExceptionMessage('Register a contextual link source');
        app(ContextualLinkSourceInterface::class)->inventory(10);
    }

    public function test_custom_source_creates_a_persisted_alert_and_laravel_event(): void
    {
        self::assertTrue(Schema::hasTable('seo_monitor_alerts'));
        app(SeoMonitorSourceRegistryInterface::class)->register(new AuditableContentSource('fixture', 'Fixture'));
        $source = new class implements SeoMonitorSeoPortInterface {
            public function findForAudit(string $context, int $sampleSize = -1): array
            {
                if ($context !== 'fixture') {
                    return [];
                }
                return [
                    new AuditableSeoRecord('catalog/item', 'fixture', 'https://elsewhere.test/catalog/item', true, true, expectedCanonical: 'https://example.test/catalog/item', schemaExpected: false),
                    new AuditableSeoRecord('catalog/another', 'fixture', 'https://example.test:443/catalog/another/', true, true, expectedCanonical: 'https://example.test/catalog/another', schemaExpected: false),
                ];
            }
        };
        $this->app->instance(SeoMonitorSeoPortInterface::class, $source);
        Event::fake([SeoAlertRaised::class]);
        $snapshot = app(SeoMonitoringService::class)->performHealthScan();
        self::assertSame(2, $snapshot->canonicalDrift->totalSampled);
        self::assertSame(1, $snapshot->canonicalDrift->fallbackCanonicalCount);
        self::assertSame(50.0, $snapshot->canonicalDrift->fallbackPercentage);
        $alerts = app(AlertRepositoryInterface::class)->findRecent();
        self::assertContains(AlertType::CANONICAL_DRIFT_SPIKE, array_map(static fn ($alert) => $alert->type(), $alerts));
        Event::assertDispatched(SeoAlertRaised::class);
    }

    public function test_crawler_uses_explicit_named_routes_and_rejects_sensitive_urls(): void
    {
        config([
            'app.url' => 'https://example.test',
            'seo-monitor.crawler_routes' => [
                'locale_prefix' => false, 'locales' => ['en'],
                'public' => ['fixture.catalog', 'fixture.admin'],
                'entry' => ['fixture.catalog'],
            ],
        ]);
        Route::get('/catalog', static fn () => 'catalog')->name('fixture.catalog');
        Route::get('/admin/private', static fn () => 'private')->name('fixture.admin');
        Route::getRoutes()->refreshNameLookups();
        $policy = app(CrawlUrlPolicy::class);
        self::assertSame('https://example.test/catalog', $policy->page('/catalog'));
        self::assertNull($policy->page('/admin/private'));
        self::assertNull($policy->page('/catalog?token=secret'));
        self::assertNull($policy->page('https://elsewhere.test/catalog'));
        self::assertSame(['https://example.test/catalog'], app(CrawlSeedSourceInterface::class)->seeds()['roots']);
    }
}
