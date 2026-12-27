<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\SeoMonitor\Application\DTOs\SeoActionCandidate;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleSettings;
use Studiobarg\SeoMonitor\Application\Services\SeoActionException;
use Studiobarg\SeoMonitor\Application\Services\SeoActionService;
use Studiobarg\SeoMonitor\Domain\Ports\EditorialActionSourceInterface;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\Ports\SearchConsolePortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\UrlInspectionPortInterface;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\ArticleEditorialActionSource;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class SeoActionCenterTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://example.com/article';
    private const SECOND = 'https://example.com/other';
    private ActionEditorialFake $editorial;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://studiobarg.test',
            'seo-monitor.actions.enabled' => true,
            'seo-monitor.search_console.enabled' => false,
            'seo-monitor.search_console.property' => 'sc-domain:example.com',
            'seo-monitor.search_console.inspection.enabled' => false,
            'seo.sitemap.auto_regenerate.enabled' => false,
        ]);
        $this->editorial = new ActionEditorialFake();
        $this->app->instance(EditorialActionSourceInterface::class, $this->editorial);
        $gsc = $this->mock(SearchConsolePortInterface::class);
        $gsc->shouldNotReceive('query');
        $gsc->shouldNotReceive('verify');
        $inspection = $this->mock(UrlInspectionPortInterface::class);
        $inspection->shouldNotReceive('inspect');
    }

    public function test_local_actions_deduplicate_and_preserve_decisions_and_history(): void
    {
        $this->editorial->items = [$this->localCandidate()];
        $service = app(SeoActionService::class);
        $this->assertSame(1, $service->refresh()['created']);
        $this->assertSame(0, $service->refresh()['created']);
        $id = (string) DB::table('seo_action_items')->value('id');
        $service->transition($id, 'open', 'in_progress', 'actor', 'شروع بررسی');
        $service->transition($id, 'in_progress', 'completed', 'actor', 'بازبینی انجام شد');
        $service->recordReview($id, 'actor', 'نتیجه با گزارش سلامت بررسی شد.');
        $this->assertSame(0, $service->refresh()['created']);
        $this->assertSame('completed', $service->find($id)->status);
        $this->assertCount(3, $service->events($id));
        $this->assertSame('manual', $service->evaluation($service->find($id))['state']);

        try {
            $service->transition($id, 'open', 'in_progress', 'actor', null);
            $this->fail('Stale action status must not overwrite the current decision.');
        } catch (SeoActionException) {
            $this->assertSame('completed', $service->find($id)->status);
        }

        $service->transition($id, 'completed', 'open', 'actor', 'مطالعه دوباره لازم است');
        $this->assertSame('open', $service->find($id)->status);
        $this->assertNull($service->find($id)->completed_at);
        $this->assertCount(4, $service->events($id));
    }

    public function test_recent_local_scan_alert_is_a_single_review_action_without_google(): void
    {
        app(AlertRepositoryInterface::class)->save(Alert::create(
            id: (string) Str::uuid(), type: AlertType::SITEMAP_INTEGRITY_LEAK,
            severity: AlertSeverity::CRITICAL, message: 'A prior scan found a sitemap problem.',
        ));
        app(AlertRepositoryInterface::class)->save(Alert::create(
            id: (string) Str::uuid(), type: AlertType::GOOGLE_INDEX_EXCLUSION,
            severity: AlertSeverity::HIGH, message: 'Old property alert must not become a local task.',
        ));
        $service = app(SeoActionService::class);
        $this->assertSame(1, $service->refresh()['created']);
        $this->assertDatabaseHas('seo_action_items', ['scope' => 'local', 'kind' => 'sitemap_review']);
        $this->assertSame(0, $service->refresh()['created']);
        $this->assertDatabaseMissing('seo_action_items', ['kind' => 'index_review']);
    }

    public function test_real_article_adapter_only_suggests_public_eligible_articles(): void
    {
        config(['seo.locales' => ['fa'], 'article.content_health.review_after_days' => 180]);
        $author = UserModel::factory()->create();
        foreach ([true, false] as $published) {
            $id = (string) Str::uuid();
            DB::table('articles')->insert([
                'id' => $id, 'author_id' => $author->id,
                'status' => $published ? 'published' : 'draft',
                'published_at' => $published ? now()->subDays(220) : null,
                'created_at' => now()->subDays(220), 'updated_at' => now()->subDays(220),
            ]);
            DB::table('article_translations')->insert([
                'id' => (string) Str::uuid(), 'article_id' => $id, 'locale' => 'fa',
                'title' => $published ? 'Public review' : 'Draft review', 'body_html' => '<p>Saved article text.</p>',
                'translation_status' => 'ready', 'translation_provider' => 'manual',
                'created_at' => now()->subDays(220), 'updated_at' => now()->subDays(220),
            ]);
            DB::table('slugs')->insert([
                'id' => (string) Str::uuid(), 'model_type' => 'article', 'model_id' => $id, 'locale' => 'fa',
                'slug' => 'action-' . $id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($published) {
                $publicId = $id;
            }
        }

        $candidates = iterator_to_array(app(ArticleEditorialActionSource::class)->candidates(10), false);
        $this->assertCount(1, $candidates);
        $this->assertSame($publicId . ':fa', $candidates[0]->target);
        $this->assertTrue($candidates[0]->evidence['review_due']);
    }

    public function test_missing_days_do_not_generate_performance_actions(): void
    {
        config(['seo-monitor.search_console.enabled' => true]);
        $end = app(SearchConsoleSettings::class)->latestDate();
        $this->seedWindow($end->subDays(26), $end, 1, 100, true);
        $this->assertSame(0, app(SeoActionService::class)->refresh()['created']);
        $this->assertSame(0, DB::table('seo_action_items')->where('scope', 'gsc')->count());
    }

    public function test_performance_and_inspection_actions_use_stored_evidence_and_property_scope(): void
    {
        config([
            'seo-monitor.search_console.enabled' => true,
            'seo-monitor.search_console.inspection.enabled' => true,
        ]);
        $end = app(SearchConsoleSettings::class)->latestDate();
        $this->seedWindow($end->subDays(55), $end->subDays(28), 4, 100);
        $this->seedWindow($end->subDays(27), $end, 1, 100, true);
        DB::table('seo_gsc_inspections')->insert([
            'property_key' => app(SearchConsoleSettings::class)->key(), 'url_hash' => hash('sha256', self::URL),
            'url' => self::URL, 'managed' => true, 'status' => 'not_indexed', 'verdict' => 'FAIL', 'checked_at' => now(),
        ]);
        $this->editorial->items = [$this->localCandidate()];

        $service = app(SeoActionService::class);
        $result = $service->refresh();
        $this->assertSame(5, $result['created']);
        $this->assertSame(0, $service->refresh()['created']);
        $this->assertDatabaseHas('seo_action_items', ['kind' => 'content_decay', 'scope' => 'gsc']);
        $this->assertDatabaseHas('seo_action_items', ['kind' => 'keyword_overlap', 'scope' => 'gsc']);
        $this->assertDatabaseHas('seo_action_items', ['kind' => 'index_review', 'scope' => 'gsc']);
        $ctr = $service->find((string) DB::table('seo_action_items')->where('kind', 'ctr_review')->value('id'));
        $this->assertSame(['example query'], $ctr->evidence['search_queries']);

        config(['seo-monitor.search_console.property' => 'sc-domain:other.example.com']);
        $this->assertNull($service->find($ctr->id));
        $this->assertSame(1, $service->listing('all', null, null)['counts']['open']);
    }

    public function test_before_after_window_is_frozen_and_requires_complete_data(): void
    {
        config(['seo-monitor.search_console.enabled' => true]);
        $this->travelTo(now()->subDays(45));
        try {
            $end = app(SearchConsoleSettings::class)->latestDate();
            $this->seedWindow($end->subDays(27), $end, 1, 100);
            $service = app(SeoActionService::class);
            $service->refresh();
            $id = (string) DB::table('seo_action_items')->where('kind', 'ctr_review')->value('id');
            $service->transition($id, 'open', 'in_progress', 'actor', null);
            $this->assertSame(28, $service->find($id)->baseline['clicks']);
            $service->transition($id, 'in_progress', 'completed', 'actor', 'Reviewed the title');
            $this->assertSame('waiting_window', $service->evaluation($service->find($id))['state']);
            $afterStart = CarbonImmutable::parse($service->find($id)->completed_at)->setTimezone('America/Los_Angeles')->startOfDay()->addDay();
        } finally {
            $this->travelBack();
        }

        $this->assertSame('missing_data', $service->evaluation($service->find($id))['state']);
        $this->seedWindow($afterStart, $afterStart->addDays(27), 2, 100);
        $evaluation = $service->evaluation($service->find($id));
        $this->assertSame('observed', $evaluation['state']);
        $this->assertSame(28, $evaluation['before']['clicks']);
        $this->assertSame(56, $evaluation['after']['clicks']);
        $service->recordReview($id, 'actor', 'Observed improvement; cause is not proven.');
        $review = DB::table('seo_action_events')->where('action_id', $id)->where('from_status', 'completed')->where('to_status', 'completed')->first();
        $this->assertSame('observed', json_decode($review->details, true)['evaluation']['state']);
    }

    public function test_index_evaluation_needs_a_new_google_crawl_after_completion(): void
    {
        config([
            'seo-monitor.search_console.enabled' => true,
            'seo-monitor.search_console.inspection.enabled' => true,
        ]);
        $key = app(SearchConsoleSettings::class)->key();
        $hash = hash('sha256', self::URL);
        DB::table('seo_gsc_inspections')->insert([
            'property_key' => $key, 'url_hash' => $hash, 'url' => self::URL, 'managed' => true,
            'status' => 'not_indexed', 'verdict' => 'FAIL', 'checked_at' => now()->subDay(),
            'last_crawl_time' => now()->subDays(2)->toAtomString(),
        ]);
        $service = app(SeoActionService::class);
        $this->assertSame(1, $service->refresh()['created']);
        $id = (string) DB::table('seo_action_items')->where('kind', 'index_review')->value('id');
        $service->transition($id, 'open', 'completed', 'actor', 'Updated robots');
        $this->assertSame('waiting_inspection', $service->evaluation($service->find($id))['state']);
        DB::table('seo_action_items')->where('id', $id)->update(['completed_at' => now()->subHours(6)]);
        DB::table('seo_gsc_inspections')->where('url_hash', $hash)->update([
            'status' => 'indexed', 'verdict' => 'PASS', 'checked_at' => now(), 'last_crawl_time' => now()->subDay()->toAtomString(),
        ]);
        $this->assertSame('waiting_inspection', $service->evaluation($service->find($id))['state']);
        DB::table('seo_gsc_inspections')->where('url_hash', $hash)->update(['last_crawl_time' => now()->subHour()->toAtomString()]);
        $evaluation = $service->evaluation($service->find($id));
        $this->assertSame('inspection_observed', $evaluation['state']);
        $this->assertFalse($evaluation['issue_remains']);
    }

    public function test_permissions_and_admin_get_do_not_generate_actions(): void
    {
        $this->withoutVite();
        config(['auth.providers.users.model' => UserModel::class, 'auth.defaults.guard' => 'web']);
        $this->seed(RolePermissionTableSeeder::class);
        $user = UserModel::factory()->create();
        $user->assignRole('author');
        $this->editorial->items = [$this->localCandidate()];
        $route = route('admin.seo-monitor.actions');
        $refresh = route('admin.seo-monitor.actions.refresh');
        $this->actingAs($user)->get($route)->assertForbidden();
        $this->post($refresh)->assertForbidden();
        $manager = UserModel::factory()->create();
        $manager->assignRole('author');
        $manager->givePermissionTo('manage-seo-monitor');
        $this->actingAs($manager)->get($route)->assertOk()->assertViewHas('state', 'ready');
        $this->assertSame(0, DB::table('seo_action_items')->count());
        $this->post($refresh)->assertRedirect()->assertSessionHas('action_refresh');
        $id = (string) DB::table('seo_action_items')->value('id');
        $this->get(route('admin.seo-monitor.actions.show', $id))->assertOk();
        $this->actingAs($user)->get(route('admin.seo-monitor.actions.show', $id))->assertForbidden();
        $this->post(route('admin.seo-monitor.actions.transition', $id), ['expected_status' => 'open', 'status' => 'in_progress'])->assertForbidden();
    }

    private function localCandidate(): SeoActionCandidate
    {
        return new SeoActionCandidate('local', 'article_review', 'article:fa', 'Public article', 'http://studiobarg.test/article', 65, [
            'article_id' => (string) Str::uuid(), 'locale' => 'fa', 'checklist_score' => 60, 'review_due' => true,
        ]);
    }

    private function seedWindow(CarbonImmutable $from, CarbonImmutable $to, int $clicks, int $impressions, bool $overlap = false): void
    {
        $property = app(SearchConsoleSettings::class)->key();
        for ($date = $from; $date->lte($to); $date = $date->addDay()) {
            $metrics = ['clicks' => $clicks, 'impressions' => $impressions, 'position' => 6.0];
            DB::table('seo_gsc_days')->insert([
                'property_key' => $property, 'date' => $date->toDateString(), ...$metrics,
                'pages_limited' => false, 'queries_limited' => false, 'page_queries_limited' => false, 'synced_at' => now(),
            ]);
            $base = ['property_key' => $property, 'date' => $date->toDateString()];
            DB::table('seo_gsc_rows')->insert([
                ...$base, 'kind' => 'page', 'row_hash' => hash('sha256', self::URL),
                'page_hash' => hash('sha256', self::URL), 'page_url' => self::URL, ...$metrics,
            ]);
            if ($overlap) {
                foreach ([self::URL, self::SECOND] as $page) {
                    DB::table('seo_gsc_rows')->insert([
                        ...$base, 'kind' => 'page_query', 'row_hash' => hash('sha256', $page . ':example query'),
                        'page_hash' => hash('sha256', $page), 'page_url' => $page,
                        'query_hash' => hash('sha256', 'example query'), 'query_text' => 'example query',
                        'clicks' => 0, 'impressions' => 10, 'position' => 6.0,
                    ]);
                }
            }
        }
    }
}

final class ActionEditorialFake implements EditorialActionSourceInterface
{
    public array $items = [];

    public function candidates(int $sampleSize): iterable
    {
        return $this->items;
    }
}
