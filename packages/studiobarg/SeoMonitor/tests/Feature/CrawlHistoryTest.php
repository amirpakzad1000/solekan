<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\SeoMonitor\Application\Services\CrawlRegressionComparator;
use Studiobarg\SeoMonitor\Application\Services\CrawlReportStore;
use Studiobarg\SeoMonitor\Application\Services\CrawlSnapshotStore;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class CrawlHistoryTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'http://studiobarg.test';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => self::ORIGIN,
            'seo-monitor.crawler.enabled' => true,
            'seo-monitor.crawler.history.enabled' => true,
            'seo-monitor.crawler.history.retention' => 30,
            'seo.sitemap.auto_regenerate.enabled' => false,
        ]);
    }

    public function test_snapshot_baseline_import_and_unknown_legacy_title(): void
    {
        config(['seo-monitor.crawler.history.enabled' => false]);
        $old = $this->row('legacy');
        unset($old['title'], $old['title_hash']);
        $this->save([$old]);
        $history = app(CrawlSnapshotStore::class);
        $this->assertSame([], $history->summaries());
        $this->assertSame(0, DB::table('seo_crawl_snapshots')->count());

        $this->travel(1)->hours();
        config(['seo-monitor.crawler.history.enabled' => true]);
        $this->save([$this->row('legacy', ['title' => '', 'title_hash' => hash('sha256', '')])]);
        $pair = $history->latestPair();
        $this->assertCount(2, $pair);
        $this->assertNull($pair[0]['rows'][0]['title_hash']);
        $this->assertSame('', $pair[1]['rows'][0]['title']);
        $this->assertNotSame($pair[0]['scanned_at'], $pair[1]['scanned_at']);
        $event = $this->event($this->compare(), 'legacy', 'title');
        $this->assertSame('unconfirmed', $event['kind']);
        $this->assertFalse($event['before_known']);
        $this->assertTrue($event['after_assessment']);
        $this->travelBack();
    }

    public function test_regression_recovery_persistence_and_informational_changes_are_distinct(): void
    {
        $this->save([
            $this->row('recover', ['status' => 404, 'analyzed' => false]),
            $this->row('regress'), $this->row('persistent', ['noindex' => true]),
            $this->row('title'), $this->row('canonical'),
            $this->row('canonical-fixed', ['canonical_state' => 'different', 'canonical_urls' => [self::ORIGIN . '/fa']]),
            $this->row('nofollow'),
        ]);
        $this->save([
            $this->row('recover'), $this->row('regress', ['status' => 500, 'analyzed' => false]),
            $this->row('persistent', ['noindex' => true]),
            $this->row('title', ['title' => 'Updated', 'title_hash' => hash('sha256', 'Updated')]),
            $this->row('canonical', ['canonical_state' => 'different', 'canonical_urls' => [self::ORIGIN . '/fa']]),
            $this->row('canonical-fixed'), $this->row('nofollow', ['nofollow' => true]),
        ]);
        $comparison = $this->compare();
        $this->assertSame('resolved', $this->event($comparison, 'recover', 'http')['kind']);
        $this->assertSame('new', $this->event($comparison, 'regress', 'http')['kind']);
        $this->assertSame('persistent', $this->event($comparison, 'persistent', 'noindex')['kind']);
        $this->assertSame('changed', $this->event($comparison, 'title', 'title')['kind']);
        $this->assertSame('new', $this->event($comparison, 'canonical', 'canonical')['kind']);
        $this->assertSame('resolved', $this->event($comparison, 'canonical-fixed', 'canonical')['kind']);
        $this->assertSame('changed', $this->event($comparison, 'nofollow', 'nofollow')['kind']);
        $this->assertSame(2, $comparison['counts']['new']);
        $this->assertSame(2, $comparison['counts']['resolved']);
        $this->assertSame(7, $comparison['coverage']['common_complete']);
        $this->assertSame(5, $comparison['coverage']['common_html']);
    }

    public function test_missing_partial_rate_limited_and_ineligible_observations_do_not_imply_resolution_or_regression(): void
    {
        $this->save([
            $this->row('old-only', ['status' => 404, 'analyzed' => false]),
            $this->row('partial', ['noindex' => true]),
            $this->row('eligibility', ['canonical_state' => 'missing', 'canonical_urls' => []]),
            $this->row('rate-limited', ['status' => 500, 'analyzed' => false]),
            $this->row('stable'),
        ]);
        $this->save([
            $this->row('new-only', ['status' => 500, 'analyzed' => false]),
            $this->row('partial', ['status' => 200, 'error' => 'body_limit', 'analyzed' => false]),
            $this->row('eligibility', ['expected' => false]),
            $this->row('rate-limited', ['status' => 429, 'analyzed' => false]), $this->row('stable'),
        ]);
        $comparison = $this->compare();
        foreach (['old-only' => 'http', 'new-only' => 'http', 'partial' => 'noindex', 'eligibility' => 'canonical', 'rate-limited' => 'http'] as $slug => $field) {
            $this->assertSame('unconfirmed', $this->event($comparison, $slug, $field)['kind']);
        }
        $this->assertSame(0, $comparison['counts']['new']);
        $this->assertSame(0, $comparison['counts']['resolved']);
        $this->assertSame(1, $comparison['coverage']['only_before']);
        $this->assertSame(1, $comparison['coverage']['only_after']);
    }

    public function test_redirect_chain_recovery_and_unchecked_or_eligibility_changes(): void
    {
        $chain = ['status' => 301, 'analyzed' => false, 'redirect_state' => 'chain', 'redirect_final_status' => 200,
            'redirect_chain' => [self::ORIGIN . '/fa/articles/alias', self::ORIGIN . '/fa/articles/mid', self::ORIGIN . '/fa/articles/target']];
        $single = [...$chain, 'redirect_state' => 'single', 'redirect_chain' => [self::ORIGIN . '/fa/articles/alias', self::ORIGIN . '/fa/articles/target']];
        $this->save([
            $this->row('alias', [...$chain, 'expected' => false]),
            $this->row('expected-alias', $single),
            $this->row('loop', [...$chain, 'redirect_state' => 'loop', 'redirect_final_status' => null]),
        ]);
        $this->save([
            $this->row('alias', [...$single, 'expected' => false]),
            $this->row('expected-alias', [...$single, 'expected' => false]),
            $this->row('loop', [...$chain, 'redirect_state' => 'unchecked', 'redirect_final_status' => null]),
        ]);
        $comparison = $this->compare();
        $this->assertSame('resolved', $this->event($comparison, 'alias', 'redirect')['kind']);
        $this->assertSame('unconfirmed', $this->event($comparison, 'expected-alias', 'redirect')['kind']);
        $this->assertSame('unconfirmed', $this->event($comparison, 'loop', 'redirect')['kind']);
    }

    public function test_snapshots_are_compact_pruned_and_scoped_even_when_scans_share_a_timestamp(): void
    {
        config(['seo-monitor.crawler.history.retention' => 2]);
        $this->save([$this->row('one', ['body' => '<p>Never persist raw HTML</p>'])]);
        $history = app(CrawlSnapshotStore::class);
        $firstId = (int) $history->summaries()[0]['id'];
        $this->assertStringNotContainsString('Never persist raw HTML', DB::table('seo_crawl_snapshots')->first()->observations);
        $this->save([$this->row('two')]);
        $this->save([$this->row('three')]);
        $this->assertCount(2, $history->summaries());
        $this->assertNull($history->find($firstId));
        $ids = array_column($history->summaries(), 'id');
        $this->assertGreaterThan((int) $ids[1], (int) $ids[0]);
        config(['app.url' => 'http://another.test']);
        $this->assertSame([], $history->summaries());
        $this->assertNull($history->find((int) $ids[0]));
        $this->assertSame(2, DB::table('seo_crawl_snapshots')->count());
        config(['app.url' => self::ORIGIN]);
        $this->assertSame($ids, array_column($history->summaries(), 'id'));
    }

    public function test_stale_lease_cannot_replace_latest_report_or_insert_a_snapshot(): void
    {
        $this->save([$this->row('kept')]);
        $store = app(CrawlReportStore::class);
        $latest = $store->latest();
        $this->expectException(\RuntimeException::class);
        try {
            $store->save($this->report([$this->row('rejected')]), '00000000-0000-4000-8000-000000000000');
        } finally {
            $this->assertSame($latest, $store->latest());
            $this->assertCount(1, app(CrawlSnapshotStore::class)->summaries());
        }
    }

    public function test_snapshot_write_failure_rolls_back_latest_report_replacement(): void
    {
        $this->save([$this->row('kept')]);
        $store = app(CrawlReportStore::class);
        $latest = $store->latest();
        $token = $store->claim();
        try {
            // Invalid synthetic report: projection fails after the latest-row update.
            $store->save([...$this->report([]), 'rows' => null], $token);
            $this->fail('Invalid snapshot must not commit a latest report.');
        } catch (\TypeError) {
            $this->assertSame($latest, $store->latest());
            $this->assertCount(1, app(CrawlSnapshotStore::class)->summaries());
        } finally {
            $store->release($token);
        }
    }

    public function test_history_page_permissions_filters_scope_and_chronological_pair(): void
    {
        $this->withoutVite();
        config(['auth.providers.users.model' => UserModel::class, 'auth.defaults.guard' => 'web']);
        $this->seed(RolePermissionTableSeeder::class);
        $this->save([$this->row('page')]);
        $this->save([$this->row('page', ['noindex' => true])]);
        $ids = array_column(app(CrawlSnapshotStore::class)->summaries(), 'id');
        $url = route('admin.seo-monitor.crawl-history');
        $author = UserModel::factory()->create();
        $author->assignRole('author');
        $this->actingAs($author)->get($url)->assertForbidden();
        $manager = UserModel::factory()->create();
        $manager->assignRole('author');
        $manager->givePermissionTo('manage-seo-monitor');
        $this->actingAs($manager)->get($url . '?kind=new&field=noindex')->assertOk()
            ->assertViewHas('events', fn ($events) => $events->total() === 1)
            ->assertViewHas('comparison', fn ($comparison) => $comparison['counts']['new'] === 1);
        $this->get(route('admin.seo-monitor.crawl-history', ['baseline' => $ids[0], 'current' => $ids[1]]))->assertOk()->assertViewHas('selectionError')->assertViewHas('comparison', null);
        config(['app.url' => 'http://another.test']);
        $this->get(route('admin.seo-monitor.crawl-history', ['current' => $ids[0]]))->assertNotFound();
        config(['seo-monitor.crawler.history.enabled' => false]);
        $this->get($url)->assertOk()->assertViewHas('state', 'disabled');
    }

    private function compare(): array
    {
        [$before, $after] = app(CrawlSnapshotStore::class)->latestPair();
        return app(CrawlRegressionComparator::class)->compare($before, $after);
    }

    private function event(array $comparison, string $slug, string $field): array
    {
        $event = collect($comparison['events'])->first(fn ($item) => $item['url'] === self::ORIGIN . '/fa/articles/' . $slug && $item['field'] === $field);
        $this->assertNotNull($event, $slug . ' / ' . $field);
        return $event;
    }

    private function row(string $slug, array $overrides = []): array
    {
        $url = self::ORIGIN . '/fa/articles/' . $slug;
        return [...[
            'url' => $url, 'status' => 200, 'error' => null, 'expected' => true, 'analyzed' => true,
            'canonical_state' => 'self', 'canonical_urls' => [$url], 'noindex' => false, 'nofollow' => false,
            'title' => 'Original', 'title_hash' => hash('sha256', 'Original'),
            'redirect_state' => null, 'redirect_chain' => [], 'redirect_final_status' => null,
        ], ...$overrides];
    }

    private function report(array $rows): array
    {
        return ['rows' => $rows, 'stop_reason' => 'queue_exhausted', 'robots_error' => null, 'robots_status' => 200, 'issues' => [], 'inventory_at' => null];
    }

    private function save(array $rows): void
    {
        $store = app(CrawlReportStore::class);
        $token = $store->claim();
        try {
            $store->save($this->report($rows), $token);
        } finally {
            $store->release($token);
        }
    }
}
