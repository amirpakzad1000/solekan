<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\Slug\Application\DTOs\SlugDTO;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Domain\Entities\SlugHistory;
use Studiobarg\Slug\Domain\Repositories\SlugHistoryRepositoryInterface;
use Studiobarg\Slug\Domain\ValueObjects\SlugLocale;
use Studiobarg\Slug\Infrastructure\Services\SlugService;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class SlugHardeningFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');
    }

    public function test_reserved_slugs_are_suffixed_and_uuid_ids_work(): void
    {
        Config::set('slug.reserved_slugs', ['admin', 'login']);
        Config::set('slug.patterns.custom', '{slug}');

        /** @var SlugServiceInterface $service */
        $service = $this->app->make(SlugServiceInterface::class);
        $uuid = (string) Str::uuid();

        $slug = $service->generate(new SlugDTO(
            source: 'admin',
            locale: 'en',
            modelType: 'custom',
            modelId: $uuid,
            patternType: 'custom',
        ));

        self::assertSame('admin-1', $slug->getValue()->toString());
        self::assertSame($uuid, $slug->getModelId());

        $found = $service->findByModel('custom', $uuid, 'en');
        self::assertNotNull($found);
        self::assertSame('admin-1', $found->getValue()->toString());
    }

    public function test_configurable_locales_are_enforced_by_slug_locale(): void
    {
        Config::set('slug.locales', ['fa', 'en', 'de']);

        $de = new SlugLocale('de');
        self::assertSame('de', $de->toString());

        $this->expectException(\InvalidArgumentException::class);
        new SlugLocale('fr');
    }

    public function test_slug_check_requires_admin_and_escapes_sql_like_wildcards(): void
    {
        /** @var SlugServiceInterface $service */
        $service = $this->app->make(SlugServiceInterface::class);
        $service->generate(new SlugDTO(
            source: 'real-slug',
            locale: 'en',
            modelType: 'tag',
            modelId: (string) Str::uuid(),
            patternType: 'tag',
        ));

        // Unauthenticated / non-admin fails closed
        /** @var UserModel $regularUser */
        $regularUser = UserModel::factory()->create();
        $this->actingAs($regularUser)
            ->getJson(route('admin.slug.check', ['entity_type' => 'tag', 'lang' => 'en', 'slug' => 'real-slug']))
            ->assertStatus(403);

        /** @var UserModel $admin */
        $admin = UserModel::factory()->create();
        RoleModel::query()->firstOrCreate(['name' => RoleModel::ROLE_ADMIN, 'guard_name' => 'web']);
        PermissionModel::query()->firstOrCreate(['name' => 'manage content', 'guard_name' => 'web']);
        $admin->assignRole(RoleModel::ROLE_ADMIN);
        $admin->givePermissionTo('manage content');

        $this->actingAs($admin);

        // Exact existing slug -> not available
        $this->getJson(route('admin.slug.check', ['entity_type' => 'tag', 'lang' => 'en', 'slug' => 'real-slug']))
            ->assertOk()
            ->assertJson(['available' => false]);

        // Wildcard '%' must be escaped and NOT match 'real-slug'
        $this->getJson(route('admin.slug.check', ['entity_type' => 'tag', 'lang' => 'en', 'slug' => '%']))
            ->assertOk()
            ->assertJson(['available' => true]);
    }

    public function test_open_redirect_targets_are_rejected_while_safe_relative_paths_redirect(): void
    {
        self::assertFalse(SlugService::isSafeRelativePath('https://evil.com/phish'));
        self::assertFalse(SlugService::isSafeRelativePath('//evil.com'));
        self::assertFalse(SlugService::isSafeRelativePath('javascript:alert(1)'));
        self::assertFalse(SlugService::isSafeRelativePath('foo\\bar'));
        self::assertTrue(SlugService::isSafeRelativePath('en/articles/safe-target'));

        /** @var SlugServiceInterface $service */
        $service = $this->app->make(SlugServiceInterface::class);
        $slug = $service->generate(new SlugDTO(
            source: 'new-safe-slug',
            locale: 'en',
            modelType: 'tag',
            modelId: (string) Str::uuid(),
            patternType: 'tag',
        ));

        /** @var SlugHistoryRepositoryInterface $historyRepo */
        $historyRepo = $this->app->make(SlugHistoryRepositoryInterface::class);
        $historyRepo->save(SlugHistory::record(
            slugId: (string) $slug->getId(),
            oldSlug: 'en/tags/evil-redirect',
            newSlug: 'https://evil.com/steal',
            locale: 'en',
        ));

        // Poisoned external redirect must resolve to null (blocked)
        self::assertNull($service->resolveRedirect('en/tags/evil-redirect'));

        $historyRepo->save(SlugHistory::record(
            slugId: (string) $slug->getId(),
            oldSlug: 'en/tags/old-safe',
            newSlug: 'en/tags/new-safe-slug',
            locale: 'en',
        ));

        self::assertSame('en/tags/new-safe-slug', $service->resolveRedirect('en/tags/old-safe'));
    }
}
