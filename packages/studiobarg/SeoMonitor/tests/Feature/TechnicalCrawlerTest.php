<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\SeoMonitor\Application\DTOs\CrawlResponse;
use Studiobarg\SeoMonitor\Application\Services\CrawlHtmlInspector;
use Studiobarg\SeoMonitor\Application\Services\CrawlReportStore;
use Studiobarg\SeoMonitor\Application\Services\CrawlUrlPolicy;
use Studiobarg\SeoMonitor\Application\Services\InternalLinkReportStore;
use Studiobarg\SeoMonitor\Application\Services\SeoActionService;
use Studiobarg\SeoMonitor\Application\Services\TechnicalCrawler;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlSeedSourceInterface;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlTransportInterface;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\CrawlAddressResolver;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\StoredCrawlSeeds;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class TechnicalCrawlerTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'http://studiobarg.test';
    private TechnicalCrawlerFakeTransport $transport;
    private TechnicalCrawlerFakeSeeds $seeds;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => self::ORIGIN,
            'seo.locales' => ['fa', 'en'],
            'seo-monitor.crawler.enabled' => true,
            'seo-monitor.crawler.allow_loopback' => false,
            'seo-monitor.crawler.delay_ms' => 0,
            'seo-monitor.crawler.request_limit' => 40,
            'seo-monitor.crawler.max_seconds' => 120,
            'seo-monitor.actions.enabled' => true,
            'seo-monitor.search_console.enabled' => false,
            'seo-monitor.internal_links.enabled' => true,
            'seo.sitemap.auto_regenerate.enabled' => false,
        ]);
        $this->transport = new TechnicalCrawlerFakeTransport();
        $this->seeds = new TechnicalCrawlerFakeSeeds();
        $this->seeds->roots = [self::ORIGIN . '/fa'];
        $this->app->instance(CrawlTransportInterface::class, $this->transport);
        $this->app->instance(CrawlSeedSourceInterface::class, $this->seeds);
        $this->transport->responses[self::ORIGIN . '/robots.txt'] = new CrawlResponse(200, ['content-type' => ['text/plain']], "User-agent: *\nDisallow: /admin");
    }

    public function test_same_origin_and_named_public_route_policy_rejects_sensitive_or_ambiguous_urls(): void
    {
        $p = app(CrawlUrlPolicy::class);
        $this->assertSame(self::ORIGIN . '/fa/articles/example', $p->page('/fa/articles/example#section'));
        $this->assertSame(self::ORIGIN . '/fa/services/example', $p->page('../services/example', self::ORIGIN . '/fa/articles/current'));
        foreach ([
            'http://127.0.0.1/fa/articles/example', 'https://studiobarg.test/fa/articles/example',
            '//external.test/fa/articles/example', 'http://user:pass@studiobarg.test/fa/articles/example',
            'http://studiobarg.test:81/fa/articles/example', '/fa/maintenance/clear-cache', '/maintenance/clear-cache',
            '/fa/admin', '/fa/logout', '/fa/forms/contact-us', '/fa/articles/example?delete=1',
            '/fa/articles/%2fmaintenance', '/fa/articles/%252e%252e', '/fa/articles/evil%5cadmin',
            '/fa/articles/example.php', 'file:///etc/passwd', 'javascript:alert(1)', '/unlocalized-page',
        ] as $unsafe) {
            $this->assertNull($p->page($unsafe), $unsafe);
        }
        $this->assertTrue($p->allows(self::ORIGIN . '/robots.txt'));
        $this->assertNull($p->page('/robots.txt')); // Never enqueued as a discovered page.
    }

    public function test_address_resolver_rejects_private_link_local_and_mixed_dns_results(): void
    {
        $this->assertSame('8.8.8.8', (new CrawlAddressResolver(fn () => ['8.8.8.8', '1.1.1.1']))->resolve('example.com', false));
        $this->assertSame('127.0.0.1', (new CrawlAddressResolver(fn () => ['127.0.0.1']))->resolve('studiobarg.test', true));
        $resolved = new CrawlAddressResolver(fn () => ['127.0.0.1']);
        $this->expectException(\RuntimeException::class);
        $resolved->resolve('studiobarg.test', false);
    }

    public function test_address_resolver_fails_closed_for_non_global_or_mixed_addresses(): void
    {
        foreach ([['10.0.0.1'], ['169.254.169.254'], ['100.64.0.1'], ['::1'], ['224.0.0.1'], ['127.0.0.2'], ['8.8.8.8', '127.0.0.1']] as $ips) {
            try {
                (new CrawlAddressResolver(fn () => $ips))->resolve('example.com', true);
                $this->fail('Unsafe IPv4 result accepted: ' . implode(',', $ips));
            } catch (\RuntimeException) {
                $this->assertTrue(true);
            }
        }
        config(['seo-monitor.crawler.allow_loopback' => true]);
        $this->assertTrue(app(CrawlUrlPolicy::class)->allowLoopback());
    }

    public function test_html_inspector_detects_header_and_meta_robots_and_eligible_canonicals(): void
    {
        $url = self::ORIGIN . '/fa/articles/example';
        $inspector = app(CrawlHtmlInspector::class);
        $facts = $inspector->inspect($url, new CrawlResponse(200, [
            'content-type' => ['text/html; charset=UTF-8'],
            'x-robots-tag' => ['otherbot: noindex', 'googlebot: nofollow'],
            'link' => ['<' . $url . '>; rel="canonical"'],
        ], '<html><head><meta name="robots" content="index, follow"><link rel="canonical" href="' . $url . '"></head><body><a href="/fa/articles/next">بعدی</a><script>var href="http://external.test";</script><template><a href="/fa/articles/hidden">hidden</a></template></body></html>'));
        $this->assertTrue($facts['analyzed']);
        $this->assertFalse($facts['noindex']); // A different user agent is not Google's robots directive.
        $this->assertTrue($facts['nofollow']);
        $this->assertSame('self', $facts['canonical_state']);
        $this->assertSame([self::ORIGIN . '/fa/articles/next'], $facts['links']);
        $other = $inspector->inspect($url, new CrawlResponse(200, ['content-type' => ['text/html'], 'x-robots-tag' => ['noindex']], '<html><head><link rel="canonical" href="https://other.example/article"></head><body>test</body></html>'));
        $this->assertTrue($other['noindex']);
        $this->assertSame('outside_or_invalid', $other['canonical_state']);
        $this->assertSame([], $other['canonical_urls']);
    }

    public function test_real_crawler_reports_title_regression_in_history_and_action_center(): void
    {
        $page = self::ORIGIN . '/fa';
        $this->seeds->expected = [$page];
        $this->transport->responses[$page] = new CrawlResponse(200, ['content-type' => ['text/html; charset=UTF-8']],
            '<html><head><title>عنوان   اصلی</title><link rel="canonical" href="' . $page . '"></head><body>test</body></html>');
        $first = app(TechnicalCrawler::class)->scan();
        $this->assertSame('عنوان اصلی', $first['rows'][0]['title']);
        $this->assertSame(hash('sha256', 'عنوان اصلی'), $first['rows'][0]['title_hash']);

        $this->transport->responses[$page] = new CrawlResponse(200, ['content-type' => ['text/html; charset=UTF-8']],
            '<html><head><link rel="canonical" href="' . $page . '"></head><body>test</body></html>');
        $second = app(TechnicalCrawler::class)->scan();
        $this->assertSame('', $second['rows'][0]['title']);
        $this->assertSame('crawl_title_review', $second['issues'][0]['kind']);
        [$old, $new] = app(\Studiobarg\SeoMonitor\Application\Services\CrawlSnapshotStore::class)->latestPair();
        $comparison = app(\Studiobarg\SeoMonitor\Application\Services\CrawlRegressionComparator::class)->compare($old, $new);
        $this->assertSame(1, $comparison['counts']['new']);
        $this->assertSame('title', $comparison['events'][0]['field']);
        app(SeoActionService::class)->refresh();
        $this->assertTrue(DB::table('seo_action_items')->where('kind', 'crawl_title_review')->where('url', $page)->exists());
    }

    public function test_scan_observes_http_errors_redirect_chains_loops_and_expected_meta_and_preserves_actions(): void
    {
        $this->seeds->expected = array_map(fn ($slug) => self::ORIGIN . '/fa/articles/' . $slug, ['target', 'isolated', 'noindex', 'mismatch']);
        $this->transport->responses[self::ORIGIN . '/fa'] = $this->html('/fa',
            '<a href="/fa/articles/missing">404</a><a href="/fa/services/error">500</a>'
            . '<a href="/fa/articles/alias">Alias</a><a href="/fa/articles/loop-a">Loop</a>'
            . '<a href="/fa/articles/external">External redirect</a><a href="/fa/articles/noindex">Noindex</a>'
            . '<a href="/fa/articles/mismatch">Mismatch</a><a href="/fa/articles/partial">Partial</a>'
            . '<a href="/fa/maintenance/clear-cache">Unsafe</a><a href="/fa/articles/target?remove=1">Unsafe query</a>'
            . '<a href="http://127.0.0.1/fa/articles/internal">SSRF</a>');
        $this->transport->responses[self::ORIGIN . '/fa/articles/missing'] = new CrawlResponse(404);
        $this->transport->responses[self::ORIGIN . '/fa/services/error'] = new CrawlResponse(500);
        $this->transport->responses[self::ORIGIN . '/fa/articles/alias'] = new CrawlResponse(301, ['location' => ['second']]);
        $this->transport->responses[self::ORIGIN . '/fa/articles/second'] = new CrawlResponse(302, ['location' => ['/fa/articles/target']]);
        $this->transport->responses[self::ORIGIN . '/fa/articles/loop-a'] = new CrawlResponse(301, ['location' => ['loop-b']]);
        $this->transport->responses[self::ORIGIN . '/fa/articles/loop-b'] = new CrawlResponse(302, ['location' => ['loop-a']]);
        $this->transport->responses[self::ORIGIN . '/fa/articles/external'] = new CrawlResponse(302, ['location' => ['http://169.254.169.254/latest/meta-data']]);
        foreach (['target', 'isolated'] as $slug) {
            $this->transport->responses[self::ORIGIN . '/fa/articles/' . $slug] = $this->html('/fa/articles/' . $slug);
        }
        $this->transport->responses[self::ORIGIN . '/fa/articles/noindex'] = $this->html('/fa/articles/noindex', '', ['x-robots-tag' => ['googlebot: noindex, nofollow']]);
        $this->transport->responses[self::ORIGIN . '/fa/articles/mismatch'] = $this->html('/fa/articles/target');
        $this->transport->responses[self::ORIGIN . '/fa/articles/partial'] = new CrawlResponse(200, [], '', 'body_limit');

        $report = app(TechnicalCrawler::class)->scan();
        $rows = collect($report['rows'])->keyBy('url');
        $this->assertSame(404, $rows[self::ORIGIN . '/fa/articles/missing']['status']);
        $this->assertSame(500, $rows[self::ORIGIN . '/fa/services/error']['status']);
        $this->assertSame('chain', $rows[self::ORIGIN . '/fa/articles/alias']['redirect_state']);
        $this->assertSame('loop', $rows[self::ORIGIN . '/fa/articles/loop-a']['redirect_state']);
        $this->assertSame('outside_scope', $rows[self::ORIGIN . '/fa/articles/external']['redirect_state']);
        $this->assertSame(0, $rows[self::ORIGIN . '/fa/articles/target']['incoming']);
        $this->assertSame(1, $rows[self::ORIGIN . '/fa/articles/target']['incoming_via_redirect']);
        $this->assertSame([self::ORIGIN . '/fa/articles/isolated'], $report['isolated']);
        $this->assertTrue($rows[self::ORIGIN . '/fa/articles/noindex']['noindex']);
        $this->assertSame('different', $rows[self::ORIGIN . '/fa/articles/mismatch']['canonical_state']);
        $this->assertContains('incomplete_page_observation', $report['warnings']);
        $this->assertSame(count($this->transport->requests), count(array_unique($this->transport->requests)));
        $this->assertNotContains(self::ORIGIN . '/fa/maintenance/clear-cache', $this->transport->requests);
        $this->assertNotContains('http://169.254.169.254/latest/meta-data', $this->transport->requests);
        $this->assertFalse(collect($report['issues'])->contains(fn ($row) => str_ends_with($row['url'], '/partial')));

        $actions = app(SeoActionService::class);
        $actions->refresh();
        $items = DB::table('seo_action_items')->whereIn('kind', ['crawl_http_error', 'crawl_redirect_review', 'crawl_meta_review', 'crawl_title_review']);
        $this->assertSame($report['issue_count'], $items->count());
        $item = (clone $items)->where('kind', 'crawl_http_error')->first();
        $actions->transition($item->id, 'open', 'dismissed', 'actor', 'خطا موقت بود.');
        $actions->refresh();
        $this->assertSame($report['issue_count'], $items->count());
        $this->assertSame('dismissed', $actions->find($item->id)->status);
    }

    public function test_request_budget_and_rate_limit_do_not_turn_unvisited_pages_into_errors(): void
    {
        config(['seo-monitor.crawler.request_limit' => 5]);
        $anchors = '';
        for ($i = 1; $i <= 8; $i++) {
            $path = '/fa/articles/item-' . $i;
            $anchors .= '<a href="' . $path . '">item</a>';
            $this->transport->responses[self::ORIGIN . $path] = $this->html($path);
        }
        $this->transport->responses[self::ORIGIN . '/fa'] = $this->html('/fa', $anchors);
        $report = app(TechnicalCrawler::class)->scan();
        $this->assertSame(5, $report['requests']);
        $this->assertSame('request_limit', $report['stop_reason']);
        $this->assertSame(0, $report['issue_count']);

        $this->transport->responses[self::ORIGIN . '/fa'] = new CrawlResponse(429);
        $this->transport->requests = [];
        $report = app(TechnicalCrawler::class)->scan();
        $this->assertSame(2, $report['requests']);
        $this->assertSame('server_backoff', $report['stop_reason']);
        $this->assertSame(0, $report['issue_count']);
    }

    public function test_lease_failure_and_staleness_preserve_saved_report_and_scope(): void
    {
        $this->transport->responses[self::ORIGIN . '/fa'] = new CrawlResponse(404);
        app(TechnicalCrawler::class)->scan();
        $store = app(CrawlReportStore::class);
        $saved = $store->latest();
        $this->assertCount(1, iterator_to_array($store->candidates(), false));
        $token = $store->claim();
        try {
            app(TechnicalCrawler::class)->scan();
            $this->fail('Concurrent scan should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('already running', $exception->getMessage());
        } finally {
            $store->release($token);
        }

        $this->transport->responses[self::ORIGIN . '/fa'] = new CrawlResponse(null, [], '', 'transport_error');
        try {
            app(TechnicalCrawler::class)->scan();
            $this->fail('All page transport failures must preserve the previous report.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('previous report preserved', $exception->getMessage());
        }
        $this->assertSame($saved, $store->latest());
        $this->assertCount(1, app(\Studiobarg\SeoMonitor\Application\Services\CrawlSnapshotStore::class)->summaries());
        config(['app.url' => 'http://another.test']);
        $this->assertNull($store->latest());
        config(['app.url' => self::ORIGIN]);
        $this->travel(8)->days();
        $this->assertCount(0, iterator_to_array($store->candidates(), false));
        $this->travelBack();
        $this->assertSame($saved, $store->latest());
    }

    public function test_expected_inventory_comes_from_fresh_phase_13_report_only(): void
    {
        app(InternalLinkReportStore::class)->save(['pages' => [
            ['url' => self::ORIGIN . '/fa/articles/example'],
            ['url' => self::ORIGIN . '/fa/maintenance/clear-cache'],
            ['url' => 'http://external.test/fa/articles/example'],
        ]]);
        $seeds = app(StoredCrawlSeeds::class)->seeds();
        $this->assertSame([self::ORIGIN . '/fa/articles/example'], $seeds['expected']);
        $this->assertContains(self::ORIGIN . '/fa', $seeds['roots']);
        $this->travel(8)->days();
        $this->assertSame([], app(StoredCrawlSeeds::class)->seeds()['expected']);
        $this->travelBack();
    }

    public function test_admin_read_never_fetches_http_and_requires_permission(): void
    {
        $this->withoutVite();
        config(['auth.providers.users.model' => UserModel::class, 'auth.defaults.guard' => 'web']);
        $this->seed(RolePermissionTableSeeder::class);
        $user = UserModel::factory()->create();
        $user->assignRole('author');
        $route = route('admin.seo-monitor.technical-crawl');
        $this->actingAs($user)->get($route)->assertForbidden();
        $manager = UserModel::factory()->create();
        $manager->assignRole('author');
        $manager->givePermissionTo('manage-seo-monitor');
        $this->actingAs($manager)->get($route)->assertOk()->assertViewHas('report', null);
        $this->assertSame([], $this->transport->requests);
        $this->assertSame(0, $this->transport->initializations);
        config(['seo-monitor.crawler.enabled' => false]);
        $this->get($route)->assertOk()->assertViewHas('state', 'disabled');
        $this->assertSame([], $this->transport->requests);
    }

    private function html(string $canonical, string $body = '', array $headers = []): CrawlResponse
    {
        return new CrawlResponse(200, ['content-type' => ['text/html; charset=UTF-8'], ...$headers],
            '<html><head><title>Test page</title><link rel="canonical" href="' . self::ORIGIN . $canonical . '"></head><body>' . $body . '</body></html>');
    }
}

final class TechnicalCrawlerFakeTransport implements CrawlTransportInterface
{
    public array $responses = [];
    public array $requests = [];
    public int $initializations = 0;

    public function initialize(): void
    {
        $this->initializations++;
    }

    public function fetch(string $url, int $timeoutMs): CrawlResponse
    {
        $this->requests[] = $url;
        if (!isset($this->responses[$url])) {
            throw new \RuntimeException('Unexpected HTTP request in test: ' . $url);
        }
        return $this->responses[$url];
    }
}

final class TechnicalCrawlerFakeSeeds implements CrawlSeedSourceInterface
{
    public array $roots = [];
    public array $expected = [];

    public function seeds(): array
    {
        return ['roots' => $this->roots, 'expected' => $this->expected, 'inventory_at' => now()->toDateTimeString(), 'warnings' => []];
    }
}
