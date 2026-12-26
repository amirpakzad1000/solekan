<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Standalone;

use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Application\Services\SeoReadModelBuilder;
use Studiobarg\Seo\Application\Contracts\ServiceSeoDataProviderInterface;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Events\SeoCreated;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Domain\Services\HreflangGeneratorService;
use Studiobarg\Seo\Infrastructure\Adapters\NullServiceSeoDataProvider;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;
use Studiobarg\Seo\Infrastructure\Services\JsonLdBuilder;
use Studiobarg\Seo\Providers\SeoServiceProvider;

final class SeoPackageTest extends TestCase
{
    private bool $admin = false;

    public function createApplication(): Application
    {
        $allowed = getenv('SEO_TEST_WITH_INTEGRATIONS') === '1' ? ['studiobarg/seo', 'studiobarg/seo-monitor', 'studiobarg/slug'] : ['studiobarg/seo'];
        $installed = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn ($p) => str_starts_with($p, 'studiobarg/')));
        sort($allowed);
        sort($installed);
        self::assertSame($allowed, $installed, 'Run only in the isolated Laravel fixture');
        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'array');
            $config->set('cache.stores.file.path', storage_path('framework/cache/seo-fixture-' . Str::uuid()));
            $config->set('session.driver', 'array');
            $config->set('queue.default', 'sync');
            // Fixture host declares its languages before provider boot.
            $config->set('seo.locales', ['en', 'de', 'fr']);
            $config->set('seo.default_locale', 'en');
            $config->set('seo.locale_prefix', true);
            $config->set('seo.contexts', ['product', 'service', 'page']);
            $config->set('seo.path_prefixes', ['product' => 'catalog', 'service' => 'services']);
            $config->set('app.url', 'https://fixture.example');
            $config->set('app.name', 'Fixture Commerce');
            $config->set('app.locale', 'en');
            if ($this->admin) {
                $config->set('seo.admin_routes_enabled', true);
                $config->set('seo.route_prefix', 'manage/meta');
                $config->set('seo.route_name_prefix', 'fixture.seo.');
            }
        });
        $app->make(Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        Storage::fake('public');
    }

    private function create(string $slug, string $locale = 'en', string $id = '1', string $context = 'product', ?string $canonical = null, string $robots = 'index,follow'): \Studiobarg\Seo\Domain\Entities\SeoMeta
    {
        return app(CreateSeoHandler::class)->handle(new CreateSeoCommand(new CreateSeoDto(
            seoableId: $id, seoableType: $context, context: $context, slug: $slug,
            metaTitle: "Title {$locale}", canonical: $canonical, robots: $robots, locale: $locale
        )));
    }

    public function test_install_brand_neutral_and_optional_service_without_tables(): void
    {
        self::assertCount(1, $this->app->getProviders(SeoServiceProvider::class));
        self::assertFalse(Route::has('admin.seo.index'));
        self::assertSame([], config('seo.seoables'));
        self::assertInstanceOf(NullServiceSeoDataProvider::class, app(ServiceSeoDataProviderInterface::class));
        self::assertNull(app(\Studiobarg\Seo\Application\Contracts\LocationSeoDataProviderInterface::class)->getCitySeoData('absent'));
        $meta = $this->create('consulting', context: 'service');
        $read = app(SeoReadModelBuilder::class)->build($meta);
        self::assertSame('https://fixture.example/en/services/consulting', $read->canonical);
        $html = app('seo.renderer')->renderGlobalFallback();
        self::assertStringContainsString('Fixture Commerce', $html);
        self::assertStringNotContainsString('Studio Barg', $html);
        self::assertStringNotContainsString('front/assets', $html);
        self::assertStringNotContainsString('og:image', $html);
        self::assertStringContainsString('<title>', Blade::render('<x-seo-meta />'));
    }

    public function test_locale_paths_canonical_schema_hreflang_and_sitemap_use_same_addresses(): void
    {
        $en = $this->create('camera', 'en');
        $de = $this->create('kamera', 'de');
        $this->create('hidden', 'de', '2', robots: 'noindex,follow');
        $this->create('duplicate', 'de', '3', canonical: 'https://fixture.example/de/catalog/kamera');
        $repository = app(SeoRepositoryInterface::class);
        self::assertSame('de', $repository->findById($de->id())->locale());
        self::assertCount(3, $repository->findAllForSitemapByLocale('product', 'de'));
        $read = app(SeoReadModelBuilder::class)->build($de);
        self::assertSame('https://fixture.example/de/catalog/kamera', $read->canonical);
        self::assertSame($read->canonical, app(JsonLdBuilder::class)->build($de)['url']);
        $links = collect(app(HreflangGeneratorService::class)->generateHreflang('1', 'product', 'product', 'de', 'kamera', ['en', 'de', 'fr']))->mapWithKeys(fn ($item) => [$item->lang() => $item->url()])->all();
        self::assertSame(['en' => 'https://fixture.example/en/catalog/camera', 'de' => 'https://fixture.example/de/catalog/kamera', 'x-default' => 'https://fixture.example/en/catalog/camera'], $links);
        $this->get('/sitemap-de.xml')->assertOk()->assertSee('https://fixture.example/de/catalog/kamera', false)
            ->assertDontSee('hidden')->assertDontSee('duplicate')->assertDontSee('/camera');
        $this->get('/sitemap-fr.xml')->assertOk()->assertDontSee('<url>', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('https://fixture.example/sitemap-de.xml', false)->assertDontSee('/storage/');
        $this->get('/sitemap-es.xml')->assertNotFound();
        app(SitemapGenerator::class)->generateLocaleSitemap('de');
        Storage::disk('public')->assertExists('sitemaps/sitemap-de.xml');
        config(['seo.locale_prefix' => false]);
        self::assertSame('https://fixture.example/catalog/camera', app(SeoReadModelBuilder::class)->build($en)->canonical);
    }

    public function test_cache_isolation_direct_writes_events_and_slug_history(): void
    {
        Event::fake([SeoCreated::class]);
        $en = $this->create('shared', 'en');
        $de = $this->create('shared', 'de');
        Event::assertDispatched(SeoCreated::class);
        $repo = app(SeoRepositoryInterface::class);
        Cache::put('fixture.unrelated', 'keep', 60);
        foreach (['array', 'file'] as $store) {
            config(['cache.default' => $store]);
            app()->setLocale('en');
            self::assertSame($en->id(), $repo->findBySlugAndContext('shared', 'product')->id());
            app()->setLocale('de');
            self::assertSame($de->id(), $repo->findBySlugAndContext('shared', 'product')->id());
            $model = EloquentSeoMeta::findOrFail($de->id());
            $model->update(['meta_title' => "Changed {$store}"]);
            self::assertSame("Changed {$store}", $repo->findBySeoable('1', 'product', 'de')->metaTitle()->value());
        }
        app(UpdateSeoHandler::class)->handle(new UpdateSeoCommand($de->id(), new UpdateSeoDto(slug: 'new-de')));
        // 'shared' still exists in the default locale, but the German record is never returned under the old path.
        self::assertSame($en->id(), $repo->findBySlugAndContext('shared', 'product')->id());
        self::assertSame($de->id(), $repo->findBySlugAndContext('new-de', 'product')->id());
        $this->assertDatabaseHas('slug_history', ['seo_meta_id' => $de->id(), 'old_slug' => 'shared', 'new_slug' => 'new-de']);
        config(['cache.default' => 'array']);
        self::assertSame('keep', Cache::get('fixture.unrelated'));
    }

    public function test_native_gate_admin_crud_and_api_validation(): void
    {
        $this->admin = true;
        $this->refreshApplication();
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->getJson(route('fixture.seo.index'))->assertUnauthorized();
        $this->actingAs(\App\Models\User::factory()->create())->getJson(route('fixture.seo.index'))->assertForbidden();
        Gate::define('manage seo', fn ($user) => $user->email === 'manager@example.com');
        $this->actingAs(\App\Models\User::factory()->create(['email' => 'manager@example.com']));
        $this->get(route('fixture.seo.create'))->assertOk()->assertSee('name="locale"', false);
        $data = ['locale' => 'de', 'seoable_id' => '99', 'seoable_type' => 'product', 'context' => 'product', 'slug' => 'admin-item', 'meta_title' => 'Admin item'];
        $this->post(route('fixture.seo.store'), $data)->assertRedirect(route('fixture.seo.index'));
        $id = EloquentSeoMeta::query()->value('id');
        $this->assertDatabaseHas('seo_meta', ['id' => $id, 'locale' => 'de']);
        $this->get(route('fixture.seo.edit', $id))->assertOk()->assertSee('Admin item');
        $this->put(route('fixture.seo.update', $id), ['slug' => 'admin-item', 'meta_title' => 'Changed', 'is_active' => 0])->assertRedirect(route('fixture.seo.index'));
        $this->assertDatabaseHas('seo_meta', ['id' => $id, 'meta_title' => 'Changed', 'is_active' => false]);
        $this->delete(route('fixture.seo.destroy', $id))->assertRedirect(route('fixture.seo.index'));
        $this->assertDatabaseMissing('seo_meta', ['id' => $id]);
        $this->getJson('/api/seo/head?slug[]=invalid&context=product')->assertStatus(400);
    }

    public function test_optional_monitor_and_slug_ports(): void
    {
        if (getenv('SEO_TEST_WITH_INTEGRATIONS') !== '1') {
            self::assertFalse(class_exists(\Studiobarg\SeoMonitor\Providers\SeoMonitorServiceProvider::class));
            self::assertInstanceOf(\Studiobarg\Seo\Infrastructure\Adapters\ConfigSeoSlugAdapter::class, app(\Studiobarg\Seo\Domain\Ports\SeoSlugPortInterface::class));
            return;
        }
        self::assertInstanceOf(\Studiobarg\Seo\Infrastructure\Adapters\SlugModuleSeoSlugAdapter::class, app(\Studiobarg\Seo\Domain\Ports\SeoSlugPortInterface::class));
        self::assertSame('slam-dnya', app(\Studiobarg\Seo\Domain\Ports\SeoSlugPortInterface::class)->generateSlug('سلام دنیا', 'fa'));
        self::assertInstanceOf(\Studiobarg\SeoMonitor\Infrastructure\Adapters\SeoModuleSeoAdapter::class, app(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface::class));
        self::assertFalse((bool) config('seo-monitor.search_console.enabled'));
        $this->artisan('seo-monitor:gsc:sync', ['--check' => true])->expectsOutput('Search Console integration is disabled.')->assertExitCode(1);
    }
}
