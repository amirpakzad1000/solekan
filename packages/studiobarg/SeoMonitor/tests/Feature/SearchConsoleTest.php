<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleReport;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleSettings;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleSyncService;
use Studiobarg\SeoMonitor\Domain\Ports\SearchConsolePortInterface;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class SearchConsoleTest extends TestCase
{
    use RefreshDatabase;

    private SearchConsoleSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'seo-monitor.search_console.enabled' => true,
            'seo-monitor.search_console.property' => 'sc-domain:example.com',
            'seo-monitor.search_console.row_limit' => 100,
            'seo.sitemap.auto_regenerate.enabled' => false,
        ]);
        $this->settings = app(SearchConsoleSettings::class);
    }

    public function test_totals_are_separate_from_details_and_missing_days_are_not_zero(): void
    {
        $day = $this->settings->latestDate();
        $fake = new FakeSearchConsole($day->toDateString());
        $sync = new SearchConsoleSyncService($fake, $this->settings);
        $this->assertSame(2, $sync->sync(7, $day));

        $report = app(SearchConsoleReport::class)->build(7, null);
        $this->assertSame(2, $report['covered_days']);
        $this->assertSame(40, $report['current']['clicks']);
        $this->assertSame(400, $report['current']['impressions']);
        $this->assertEqualsWithDelta(10.0, $report['current']['ctr'], 0.0001);
        $this->assertEqualsWithDelta(8.0, $report['current']['position'], 0.0001);
        $this->assertFalse($report['can_compare']);

        $page = app(SearchConsoleReport::class)->build(7, 'https://example.com/a');
        $this->assertSame(4, $page['current']['clicks']);
        $this->assertCount(1, $page['queries']);
        $missing = app(SearchConsoleReport::class)->build(7, 'https://example.com/missing');
        $this->assertNull($missing['current']['clicks']);
    }

    public function test_repeated_sync_replaces_rows_and_failed_day_preserves_snapshot(): void
    {
        $day = $this->settings->latestDate();
        $fake = new FakeSearchConsole($day->toDateString());
        $sync = new SearchConsoleSyncService($fake, $this->settings);
        $sync->sync(1, $day);
        $sync->sync(1, $day);
        $this->assertSame(1, DB::table('seo_gsc_days')->count());
        $this->assertSame(3, DB::table('seo_gsc_rows')->count());

        $fake->clicks = 9;
        $fake->failDetail = true;
        try {
            $sync->sync(1, $day);
            $this->fail('Expected detail request to fail.');
        } catch (SearchConsoleException) {
            $this->assertSame(3, DB::table('seo_gsc_rows')->count());
            $this->assertSame(10, (int) DB::table('seo_gsc_days')->value('clicks'));
        }

        $fake->failDetail = false;
        $fake->emptyDetails = true;
        $sync->sync(1, $day);
        $this->assertSame(9, (int) DB::table('seo_gsc_days')->value('clicks'));
        $this->assertSame(0, DB::table('seo_gsc_rows')->count());
    }

    public function test_cap_is_flagged_and_properties_are_isolated(): void
    {
        $day = $this->settings->latestDate();
        $fake = new FakeSearchConsole($day->toDateString());
        $fake->fullBatch = true;
        (new SearchConsoleSyncService($fake, $this->settings))->sync(1, $day);

        $report = app(SearchConsoleReport::class)->build(7, null);
        $this->assertTrue($report['detail_limited']);
        $this->assertSame(100, DB::table('seo_gsc_rows')->where('kind', 'page')->count());

        config(['seo-monitor.search_console.property' => 'sc-domain:other.example.com']);
        $other = app(SearchConsoleReport::class)->build(7, null);
        $this->assertSame(0, $other['covered_days']);
        $this->assertNull($other['current']['clicks']);
    }

    public function test_report_requires_monitoring_permission_and_does_not_contact_google(): void
    {
        $this->withoutVite();
        config(['auth.providers.users.model' => UserModel::class, 'auth.defaults.guard' => 'web']);
        $this->seed(RolePermissionTableSeeder::class);
        $user = UserModel::factory()->create();
        $user->assignRole('author');
        $route = route('admin.seo-monitor.search-console');
        $google = $this->mock(SearchConsolePortInterface::class);
        $google->shouldNotReceive('query');
        $google->shouldNotReceive('verify');
        $this->actingAs($user)->get($route)->assertForbidden();

        $manager = UserModel::factory()->create();
        $manager->assignRole('author');
        $manager->givePermissionTo('manage-seo-monitor');
        $this->actingAs($manager)->get($route)->assertOk()->assertViewHas('status', 'ready');
        config(['seo-monitor.search_console.enabled' => false]);
        $this->get($route)->assertOk()->assertViewHas('status', 'disabled');
    }

    public function test_disabled_sync_does_not_contact_google(): void
    {
        config(['seo-monitor.search_console.enabled' => false]);
        $fake = $this->mock(SearchConsolePortInterface::class);
        $fake->shouldNotReceive('query');
        $fake->shouldNotReceive('verify');
        $this->artisan('seo-monitor:gsc:sync')->assertFailed();
    }
}

final class FakeSearchConsole implements SearchConsolePortInterface
{
    public int $clicks = 10;
    public bool $failDetail = false;
    public bool $emptyDetails = false;
    public bool $fullBatch = false;

    public function __construct(private readonly string $date) {}

    public function verify(string $property): void {}

    public function query(string $property, array $parameters): array
    {
        if ($parameters['dimensions'] === ['date']) {
            $rows = [$this->row([$this->date], $this->clicks, 100, 2.0)];
            if ($parameters['startDate'] !== $parameters['endDate']) {
                $rows[] = $this->row([\Carbon\CarbonImmutable::parse($this->date)->subDay()->toDateString()], 30, 300, 10.0);
            }
            return $rows;
        }
        if ($this->failDetail && $parameters['dimensions'] === ['page', 'query']) {
            throw new SearchConsoleException('Simulated API error.');
        }
        if ($this->emptyDetails) {
            return [];
        }
        if ($this->fullBatch && $parameters['dimensions'] === ['page']) {
            return array_map(fn ($i) => $this->row(['https://example.com/' . $i], 1, 10, 5), range(1, $parameters['rowLimit']));
        }

        return [match ($parameters['dimensions']) {
            ['page'] => $this->row(['https://example.com/a'], 2, 20, 6.0),
            ['query'] => $this->row(['example query'], 1, 10, 8.0),
            ['page', 'query'] => $this->row(['https://example.com/a', 'example query'], 1, 10, 8.0),
        }];
    }

    private function row(array $keys, int $clicks, int $impressions, float $position): array
    {
        return compact('keys', 'clicks', 'impressions', 'position');
    }
}
