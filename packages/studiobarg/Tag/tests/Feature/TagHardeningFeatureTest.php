<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\Tag\Application\Commands\CreateTagCommand;
use Studiobarg\Tag\Application\Commands\DeleteTagCommand;
use Studiobarg\Tag\Application\Commands\UpdateTagCommand;
use Studiobarg\Tag\Application\Handlers\CreateTagHandler;
use Studiobarg\Tag\Application\Handlers\DeleteTagHandler;
use Studiobarg\Tag\Application\Handlers\UpdateTagHandler;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Infrastructure\Adapters\NullTagSlugAdapter;
use Studiobarg\Tag\Infrastructure\Adapters\SlugModuleTagSlugAdapter;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class TagHardeningFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');
    }

    public function test_slug_port_syncs_updates_and_deletes_slugs_atomically(): void
    {
        $port = $this->app->make(TagSlugPortInterface::class);
        self::assertInstanceOf(SlugModuleTagSlugAdapter::class, $port);

        $create = $this->app->make(CreateTagHandler::class);
        $update = $this->app->make(UpdateTagHandler::class);
        $delete = $this->app->make(DeleteTagHandler::class);

        $tagId = $create->handle(new CreateTagCommand([
            'fa' => ['name' => 'سئو تکنیکال'],
            'en' => ['name' => 'Technical SEO'],
        ]));

        $slugs = $port->getActiveSlugs($tagId);
        self::assertArrayHasKey('en', $slugs);
        self::assertSame('en/tags/technical-seo', $slugs['en']);

        $update->handle(new UpdateTagCommand($tagId, [
            'fa' => ['name' => 'سئو پیشرفته'],
            'en' => ['name' => 'Advanced SEO'],
        ]));

        $updatedSlugs = $port->getActiveSlugs($tagId);
        self::assertSame('en/tags/advanced-seo', $updatedSlugs['en']);
        $this->assertDatabaseHas('slug_histories', [
            'old_slug' => 'en/tags/technical-seo',
            'new_slug' => 'en/tags/advanced-seo',
        ]);

        $delete->handle(new DeleteTagCommand($tagId));
        self::assertSame([], $port->getActiveSlugs($tagId));
    }

    public function test_standalone_null_slug_adapter_works_without_slug_module(): void
    {
        $this->app->instance(TagSlugPortInterface::class, new NullTagSlugAdapter());

        $create = $this->app->make(CreateTagHandler::class);
        $tagId = $create->handle(new CreateTagCommand([
            'en' => ['name' => 'Standalone Tag'],
        ]));

        $this->assertDatabaseHas('tags', ['id' => $tagId]);
        $port = $this->app->make(TagSlugPortInterface::class);
        self::assertTrue($port->isSlugAvailable('anything', 'en'));
        self::assertSame([], $port->getActiveSlugs($tagId));
    }

    public function test_admin_tag_routes_and_quick_store_enforce_fail_closed_rbac_and_validation(): void
    {
        /** @var UserModel $nonAdmin */
        $nonAdmin = UserModel::factory()->create();
        $this->actingAs($nonAdmin);

        $this->get(route('admin.tags.index'))->assertStatus(403);
        $this->postJson(route('admin.tags.quick-store'), ['name_fa' => 'تست'])->assertStatus(403);

        /** @var UserModel $admin */
        $admin = UserModel::factory()->create();
        RoleModel::query()->firstOrCreate(['name' => RoleModel::ROLE_ADMIN, 'guard_name' => 'web']);
        PermissionModel::query()->firstOrCreate(['name' => 'manage content', 'guard_name' => 'web']);
        $admin->assignRole(RoleModel::ROLE_ADMIN);
        $admin->givePermissionTo('manage content');

        $this->actingAs($admin);

        // Validation failure
        $this->postJson(route('admin.tags.quick-store'), ['name_fa' => ''])
            ->assertStatus(422);

        // Successful quick-store
        $response = $this->postJson(route('admin.tags.quick-store'), [
            'name_fa' => 'تست سریع',
            'name_en' => 'Quick Test',
        ])->assertStatus(201);

        $response->assertJsonPath('label', 'تست سریع (Quick Test)');
        $tagId = $response->json('id');
        self::assertTrue(Str::isUuid($tagId));

        // Taggables table accepts both UUID and integer IDs in SQLite
        DB::table('taggables')->insert([
            'tag_id' => $tagId,
            'taggable_type' => 'product',
            'taggable_id' => '42',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->assertDatabaseHas('taggables', [
            'tag_id' => $tagId,
            'taggable_type' => 'product',
            'taggable_id' => '42',
        ]);
    }
}
