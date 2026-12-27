<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\SeoMonitor\Application\DTOs\ContextualLinkPage;
use Studiobarg\SeoMonitor\Application\Services\InternalLinkReportStore;
use Studiobarg\SeoMonitor\Application\Services\InternalLinkScanner;
use Studiobarg\SeoMonitor\Application\Services\SeoActionService;
use Studiobarg\SeoMonitor\Domain\Ports\ContextualLinkSourceInterface;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\ContentContextualLinkSource;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class InternalLinkIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    private InternalLinkFake $source;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://studiobarg.test',
            'seo.locales' => ['fa', 'en'],
            'seo-monitor.internal_links.enabled' => true,
            'seo-monitor.actions.enabled' => true,
            'seo-monitor.search_console.enabled' => false,
            'seo.sitemap.auto_regenerate.enabled' => false,
        ]);
        $this->source = new InternalLinkFake();
        $this->app->instance(ContextualLinkSourceInterface::class, $this->source);
    }

    public function test_bounded_graph_suggests_only_same_language_nonlinked_related_targets(): void
    {
        $this->source->pages = [
            $this->page('a', 'article', 'fa', 'راهنمای خرید', ['/fa/articles/b', '/fa/articles/b', '/fa/articles/a', '/fa/articles/draft', '/fa/articles/missing', '/fa/contact'], 'طراحی سايت فروشگاهی و راهنمای سایت'),
            $this->page('b', 'article', 'fa', 'راهنمای سایت', null),
            $this->page('s', 'service', 'fa', 'طراحی سایت فروشگاهی', null),
            $this->page('tag', 'service', 'fa', 'تحلیل تجربه کاربر', null),
            $this->page('foreign', 'service', 'en', 'طراحی سایت فروشگاهی', null),
            $this->page('unknown', 'page', 'fa', 'نامرتبط با متن', null),
        ];
        $this->source->tags = [
            'article:a:fa' => ['shared'], 'service:tag:fa' => ['shared'], 'service:foreign:en' => ['shared'],
        ];
        $this->source->checks = [
            ['path' => '/fa/articles/draft', 'state' => 'not_public'],
            ['path' => '/fa/articles/missing', 'state' => 'unresolved'],
            ['path' => '/fa/contact', 'state' => 'unchecked'],
        ];
        $report = app(InternalLinkScanner::class)->scan();

        $this->assertSame(1, $report['analyzed']);
        $this->assertCount(6, $report['pages']);
        $rows = collect($report['pages'])->keyBy('key');
        $this->assertSame(1, $rows['article:b:fa']['incoming']);
        $this->assertSame(1, $rows['article:a:fa']['outgoing']);
        $this->assertNull($rows['service:s:fa']['outgoing']);
        $this->assertCount(2, $report['suggestions']);
        $this->assertSame('service:s:fa', $report['suggestions'][0]['target']['key']);
        $this->assertTrue($report['suggestions'][0]['title_mentioned']);
        $this->assertSame('service:tag:fa', $report['suggestions'][1]['target']['key']);
        $this->assertFalse($report['suggestions'][1]['title_mentioned']);
        $this->assertSame(1, $report['suggestions'][1]['shared_tags']);
        $this->assertCount(2, $report['reviews']);
        $this->assertSame(2, $report['checked_article_paths']);

        $actions = app(SeoActionService::class);
        $actions->refresh();
        $items = DB::table('seo_action_items')->whereIn('kind', ['contextual_link_opportunity', 'contextual_link_review']);
        $this->assertSame(4, $items->count());
        $item = (clone $items)->where('kind', 'contextual_link_opportunity')->first();
        $actions->transition($item->id, 'open', 'dismissed', 'actor', 'این رابطه فعلاً مناسب نیست.');
        $actions->refresh();
        $this->assertSame(4, $items->count());
        $this->assertSame('dismissed', $actions->find($item->id)->status);
    }

    public function test_snapshot_scope_staleness_and_failed_scan_preserve_previous_report(): void
    {
        $this->source->pages = [
            $this->page('a', 'article', 'fa', 'راهنمای خرید', [], 'طراحی سایت فروشگاهی'),
            $this->page('s', 'service', 'fa', 'طراحی سایت فروشگاهی', null),
        ];
        $scanner = app(InternalLinkScanner::class);
        $store = app(InternalLinkReportStore::class);
        $scanner->scan();
        $saved = $store->latest();
        $this->assertCount(1, iterator_to_array($store->candidates(), false));
        $this->source->fail = true;
        try {
            $scanner->scan();
            $this->fail('The failed source should abort the scan.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('source failed', $exception->getMessage());
        }
        $this->assertSame($saved, $store->latest());

        config(['app.url' => 'http://another.test']);
        $this->assertNull($store->latest());
        config(['app.url' => 'http://studiobarg.test']);
        $this->travel(8)->days();
        $this->assertCount(0, iterator_to_array($store->candidates(), false));
        $this->assertSame($saved, $store->latest());
        $this->travelBack();
        config(['seo-monitor.internal_links.enabled' => false]);
        $this->assertNull($store->latest());
    }

    public function test_ambiguous_routes_are_not_counted_as_known_targets(): void
    {
        $this->source->pages = [
            $this->page('a', 'article', 'fa', 'راهنمای خرید', ['/fa/articles/b'], 'راهنمای سایت'),
            $this->page('b', 'article', 'fa', 'راهنمای سایت', null),
            new ContextualLinkPage('other', 'page', 'fa', 'راهنمای سایت', 'http://studiobarg.test/fa/articles/b', '/fa/articles/b', null),
        ];
        $report = app(InternalLinkScanner::class)->scan();
        $this->assertContains('ambiguous_url', $report['warnings']);
        $this->assertCount(1, $report['pages']);
        $this->assertSame(0, $report['pages'][0]['outgoing']);
        $this->assertCount(0, $report['suggestions']);
    }

    public function test_real_article_source_reads_rendered_editorjs_and_excludes_drafts(): void
    {
        config(['seo.locales' => ['fa']]);
        $author = UserModel::factory()->create();
        foreach (['source' => true, 'target' => true, 'draft' => false] as $slug => $published) {
            $id = (string) Str::uuid();
            DB::table('articles')->insert([
                'id' => $id, 'author_id' => $author->id,
                'status' => $published ? 'published' : 'draft',
                'published_at' => $published ? now()->subDay() : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $bodyDelta = $slug === 'source' ? json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '<a href="/fa/articles/target">راهنمای سایت</a>']],
            ]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null;
            DB::table('article_translations')->insert([
                'id' => (string) Str::uuid(), 'article_id' => $id, 'locale' => 'fa',
                'title' => 'عنوان ' . $slug, 'body_html' => '<p><a href="/fa/articles/legacy">Legacy</a></p>', 'body_delta' => $bodyDelta,
                'translation_status' => 'ready', 'translation_provider' => 'manual',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('slugs')->insert([
                'id' => (string) Str::uuid(), 'model_type' => 'article', 'model_id' => $id, 'locale' => 'fa',
                'slug' => $slug, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->app->forgetInstance(ContextualLinkSourceInterface::class);
        $real = app(ContentContextualLinkSource::class);
        $inventory = $real->inventory(20);
        $articles = collect($inventory['pages'])->where('context', 'article')->keyBy('path');
        $this->assertCount(2, $articles);
        $source = $articles['/fa/articles/source'];
        $this->assertSame(['/fa/articles/target'], $source->paths);
        $this->assertArrayNotHasKey('/fa/articles/draft', $articles->all());
    }

    public function test_real_service_and_english_page_require_matching_public_canonical(): void
    {
        app()->setLocale('fa');
        $service = (string) Str::uuid();
        DB::table('services')->insert([
            'id' => $service, 'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('service_translations')->insert([
            'service_id' => $service, 'locale' => 'fa', 'slug' => 'shop-design', 'title' => 'طراحی سایت فروشگاهی',
            'description' => '<p>' . str_repeat('توضیح خدمت طراحی سایت فروشگاهی. ', 8) . '</p>',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('slugs')->insert([
            'id' => (string) Str::uuid(), 'model_type' => 'service', 'model_id' => $service, 'locale' => 'fa',
            'slug' => 'shop-design', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $servicePath = route('services.category.show', ['locale' => 'fa', 'slug' => 'shop-design'], false);
        \Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta::create([
            'model_id' => $service, 'model_type' => 'service', 'context' => 'service', 'locale' => 'fa',
            'slug' => 'shop-design', 'is_active' => true, 'robots' => 'index,follow',
            'canonical' => 'http://studiobarg.test' . $servicePath,
        ]);

        foreach (['english-guide' => true, 'alternate-guide' => false] as $slug => $selfCanonical) {
            $id = (string) Str::ulid();
            DB::table('pages')->insert([
                'id' => $id, 'title' => 'English guide', 'content' => '<p>Legacy</p>',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('page_translations')->insert([
                'page_id' => $id, 'locale' => 'en', 'title' => 'English guide', 'body_html' => '<p>Translated guide</p>',
                'translation_status' => 'ready', 'translation_provider' => 'manual', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('slugs')->insert([
                'id' => (string) Str::uuid(), 'model_type' => 'page', 'model_id' => $id, 'locale' => 'en',
                'slug' => $slug, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $pagePath = route('pages.show', ['locale' => 'en', 'slug' => $slug], false);
            \Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta::create([
                'model_id' => $id, 'model_type' => 'page', 'context' => 'page', 'locale' => 'en',
                'slug' => $slug, 'is_active' => true, 'robots' => 'index,follow',
                'canonical' => 'http://studiobarg.test' . ($selfCanonical ? $pagePath : '/en/another'),
            ]);
        }

        $inventory = app(ContentContextualLinkSource::class)->inventory(20);
        $pages = collect($inventory['pages']);
        $this->assertSame('fa', app()->getLocale());
        $this->assertTrue($pages->contains(fn ($page) => $page->context === 'service' && $page->id === $service
            && $page->path === $servicePath && $page->paths === []), implode(', ', $inventory['warnings']));
        $this->assertTrue($pages->contains(fn ($page) => $page->context === 'page' && $page->locale === 'en'
            && str_ends_with($page->path, '/english-guide')));
        $this->assertFalse($pages->contains(fn ($page) => str_ends_with($page->path, '/alternate-guide')));
    }

    public function test_admin_read_does_not_scan_and_scan_requires_permission(): void
    {
        $this->withoutVite();
        config(['auth.providers.users.model' => UserModel::class, 'auth.defaults.guard' => 'web']);
        $this->seed(RolePermissionTableSeeder::class);
        $user = UserModel::factory()->create();
        $user->assignRole('author');
        $index = route('admin.seo-monitor.internal-links');
        $scan = route('admin.seo-monitor.internal-links.scan');
        $this->actingAs($user)->get($index)->assertForbidden();
        $this->post($scan)->assertForbidden();
        $manager = UserModel::factory()->create();
        $manager->assignRole('author');
        $manager->givePermissionTo('manage-seo-monitor');
        $this->actingAs($manager)->get($index)->assertOk()->assertViewHas('report', null);
        $this->assertSame(0, $this->source->invocations);
        $this->post($scan)->assertRedirect($index)->assertSessionHas('link_success');
        $this->assertSame(1, $this->source->invocations);
        $this->get($index)->assertOk();
        $this->assertSame(1, $this->source->invocations);
    }

    private function page(string $id, string $context, string $locale, string $title, ?array $paths, string $text = ''): ContextualLinkPage
    {
        $path = '/' . $locale . '/' . match ($context) {
            'article' => 'articles/', 'service' => 'services/', default => '',
        } . $id;
        return new ContextualLinkPage($id, $context, $locale, $title, 'http://studiobarg.test' . $path, $path, $paths, $text);
    }
}

final class InternalLinkFake implements ContextualLinkSourceInterface
{
    public array $pages = [];
    public array $checks = [];
    public array $tags = [];
    public bool $fail = false;
    public int $invocations = 0;

    public function inventory(int $limit): array
    {
        $this->invocations++;
        if ($this->fail) {
            throw new \RuntimeException('source failed');
        }
        return ['pages' => $this->pages, 'coverage' => [], 'warnings' => [], 'tags' => $this->tags];
    }

    public function inspectArticlePaths(array $paths): array
    {
        return array_values(array_filter($this->checks, fn ($row) => in_array($row['path'], $paths, true)));
    }
}
