<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Events\SeoCreated;
use Studiobarg\Seo\Domain\Events\SeoDeleted;
use Studiobarg\Seo\Domain\Events\SeoUpdated;
use Studiobarg\Seo\Domain\Policies\SeoPolicy;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Domain\ValueObjects\CanonicalUrl;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\Seo\Infrastructure\Persistence\Repositories\EloquentSeoRepository;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;
use Studiobarg\Seo\Infrastructure\Support\SeoUrlNormalizer;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class SeoHardeningAndPortabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');
    }

    public function test_admin_seo_routes_fail_closed_for_guests_and_unauthorized_users(): void
    {
        $this->get('/admin/seo')->assertRedirect();

        $user = UserModel::factory()->create();
        $this->actingAs($user, 'web');

        $this->get('/admin/seo')->assertForbidden();
        $this->post('/admin/seo', [])->assertForbidden();
    }

    public function test_authorized_admin_can_list_create_and_search_seo_safely(): void
    {
        /** @var UserModel $admin */
        $admin = UserModel::factory()->create();
        RoleModel::query()->firstOrCreate(['name' => RoleModel::ROLE_ADMIN, 'guard_name' => 'web']);
        $perm = PermissionModel::query()->firstOrCreate(['name' => 'manage seo', 'guard_name' => 'web']);
        $admin->assignRole(RoleModel::ROLE_ADMIN);
        $admin->givePermissionTo($perm);

        EloquentSeoMeta::create([
            'id' => (string) Str::uuid(),
            'model_id' => '100',
            'model_type' => 'custom_item',
            'locale' => 'fa',
            'context' => 'page',
            'slug' => '100%-discount',
            'meta_title' => 'Literal Percent',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        EloquentSeoMeta::create([
            'id' => (string) Str::uuid(),
            'model_id' => '200',
            'model_type' => 'custom_item',
            'locale' => 'fa',
            'context' => 'page',
            'slug' => 'other-page',
            'meta_title' => 'Other Page',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'web');

        $response = $this->get('/admin/seo?search=100%');
        $response->assertOk();
        $response->assertSee('100%-discount');
        $response->assertDontSee('other-page');
    }

    public function test_json_ld_escapes_script_breakout_and_component_renders(): void
    {
        $payload = [
            'id' => (string) Str::uuid(),
            'title' => 'Test </script><script>alert(1)</script>',
            'slug' => 'xss-test',
            'meta_title' => 'XSS </script> Test',
            'meta_description' => 'Desc </script>',
        ];

        $entity = new class($payload) extends Model {
            public $incrementing = false;
            protected $keyType = 'string';
            protected $guarded = [];

            public function getMorphClass()
            {
                return 'custom_article';
            }
        };

        $html = app('seo.renderer')->render($entity);

        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertStringContainsString('<script type="application/ld+json">', $html);

        $renderedComponent = Blade::render('<x-seo-meta :entity="$entity" />', ['entity' => $entity]);
        $this->assertStringNotContainsString('</script><script>alert(1)', $renderedComponent);
    }

    public function test_sitemap_escapes_xml_characters_and_respects_seo_locales_config(): void
    {
        Storage::fake('public');
        config(['seo.locales' => ['fa']]);

        EloquentSeoMeta::create([
            'id' => (string) Str::uuid(),
            'model_id' => '42',
            'model_type' => 'page',
            'locale' => 'fa',
            'context' => 'page',
            'slug' => 'a&b<c>"d\'',
            'meta_title' => 'XML Test',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        /** @var SitemapGenerator $generator */
        $generator = app(SitemapGenerator::class);
        $generator->generateLocaleSitemap('fa', true);

        $xml = Storage::disk('public')->get('sitemaps/sitemap-fa.xml');
        $this->assertNotEmpty($xml);
        $this->assertStringContainsString('%26', $xml);
        $this->assertStringNotContainsString('a&b<c>', $xml);
    }

    public function test_canonical_url_rejects_non_http_schemes(): void
    {
        $valid = new CanonicalUrl('https://example.com/articles/test');
        $this->assertSame('https://example.com/articles/test', $valid->value());

        $this->expectException(\InvalidArgumentException::class);
        new CanonicalUrl('javascript://example.com/%0aalert(1)');
    }

    public function test_redirect_safety_blocks_external_hosts_and_protocol_relative_urls(): void
    {
        config(['app.url' => 'https://studiobarg.test']);

        $this->assertTrue(SeoUrlNormalizer::isSafeRedirectTarget('/articles/new-slug', 'studiobarg.test'));
        $this->assertTrue(SeoUrlNormalizer::isSafeRedirectTarget('https://studiobarg.test/articles/new-slug', 'studiobarg.test'));
        $this->assertFalse(SeoUrlNormalizer::isSafeRedirectTarget('https://evil.test/phish', 'studiobarg.test'));
        $this->assertFalse(SeoUrlNormalizer::isSafeRedirectTarget('//evil.test/phish', 'studiobarg.test'));
        $this->assertFalse(SeoUrlNormalizer::isSafeRedirectTarget('javascript:alert(1)', 'studiobarg.test'));
    }

    public function test_domain_policy_handles_all_contexts_without_match_errors_and_events_are_pure(): void
    {
        $policy = new SeoPolicy();

        $this->assertSame(0.6, $policy->determineSitemapPriority(SeoContextType::fromString('article'), 0.6));
        $this->assertSame('daily', $policy->determineSitemapChangefreq(SeoContextType::fromString('custom_entity'), 'daily'));
        $this->assertSame('hourly', $policy->determineSitemapChangefreq('hourly_feed', 'hourly'));

        $this->assertSame('custom_product', SeoContextType::fromString('custom_product')->value);
        $this->assertNull(SeoContextType::tryFrom('Invalid Context!'));

        $created = new SeoCreated('id-1', '99', 'product', 'page', 'my-product');
        $this->assertSame('seo.created', SeoCreated::eventName());
        $this->assertFalse(is_subclass_of(SeoCreated::class, \Eventing\Support\BaseDomainEvent::class));
        $this->assertSame('my-product', SeoCreated::fromPayload($created->toPayload())->slug);

        $updated = new SeoUpdated('id-1', '99', 'product', 'page', 'my-product', ['slug' => 'new']);
        $this->assertSame('seo.updated', SeoUpdated::eventName());
        $this->assertSame(['slug' => 'new'], SeoUpdated::fromPayload($updated->toPayload())->changes);

        $deleted = new SeoDeleted('id-1', '99', 'product', 'page', 'my-product');
        $this->assertSame('seo.deleted', SeoDeleted::eventName());
        $this->assertSame('99', SeoDeleted::fromPayload($deleted->toPayload())->seoableId);
    }

    public function test_ocp_seoable_resolver_supports_runtime_registration_and_arbitrary_model_ids(): void
    {
        /** @var SeoableResolverInterface $resolver */
        $resolver = app(SeoableResolverInterface::class);
        $resolver->register('custom_product', [
            'model' => 'App\\Models\\CustomProduct',
            'context' => 'catalog_item',
            'path_segments' => ['products'],
            'param_keys' => ['product'],
        ]);

        $this->assertTrue($resolver->resolveContext('custom_product')->equals('catalog_item'));
        $this->assertSame('catalog_item', $resolver->pathMap()['products'] ?? null);
        $this->assertContains('product', $resolver->paramKeys());

        /** @var EloquentSeoRepository $repo */
        $repo = app(EloquentSeoRepository::class);
        foreach (['42', '01ARZ3NDEKTSV4RRFFQ69G5FAV', (string) Str::uuid()] as $idx => $id) {
            $meta = new SeoMeta(
                id: (string) Str::uuid(),
                seoableId: $id,
                seoableType: 'custom_product',
                context: SeoContextType::fromString('catalog_item'),
                slug: 'item-' . $idx . '-' . Str::random(5),
            );
            $repo->save($meta);

            $found = $repo->findBySeoable($id, 'custom_product');
            $this->assertNotNull($found);
            $this->assertSame($id, $found->seoableId());
        }
    }

    public function test_sidebar_menu_and_rate_limiter_are_registered(): void
    {
        $this->assertNotNull(RateLimiter::limiter('seo-api'));

        if ($this->app->bound(SidebarMenuRegistryInterface::class)) {
            /** @var SidebarMenuRegistryInterface $registry */
            $registry = $this->app->make(SidebarMenuRegistryInterface::class);
            $seoItem = collect($registry->getItems())->firstWhere('key', 'seo');

            $this->assertNotNull($seoItem);
            $this->assertSame(130, $seoItem->order);
            $childRoutes = array_map(static fn ($c) => $c->route, $seoItem->children);
            $this->assertContains('admin.seo.index', $childRoutes);
            $this->assertContains('admin.seo.create', $childRoutes);
        }
    }
}
