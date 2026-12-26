<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class AdminArticleQuickStoreTagTest extends TestCase
{
    private function createAdminUser(): UserModel
    {
        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');

        $this->seed(\Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder::class);

        $user = UserModel::factory()->create();
        $user->assignRole('author');

        return $user;
    }

    #[Test]
    public function it_allows_authenticated_user_to_quick_store_bilingual_tag_via_ajax(): void
    {
        $user = $this->createAdminUser();
        $unique = uniqid();
        $nameFa = 'طراحی سایت ' . $unique;
        $nameEn = 'Web Design ' . $unique;

        $response = $this->actingAs($user)->postJson(route('admin.articles.tags.quick-store'), [
            'name_fa' => $nameFa,
            'name_en' => $nameEn,
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'id',
            'label',
            'name',
            'name_en',
        ]);

        $tagId = $response->json('id');
        $this->assertTrue(Str::isUuid($tagId), 'Returned tag ID must be a valid UUID');
        $this->assertEquals("{$nameFa} ({$nameEn})", $response->json('label'));
        $this->assertEquals($nameFa, $response->json('name'));
        $this->assertEquals($nameEn, $response->json('name_en'));

        // Verify tags table has the single UUID entity
        $this->assertDatabaseHas('tags', ['id' => $tagId]);

        // Verify translations in tag_translations table
        if (Schema::hasTable('tag_translations')) {
            $this->assertDatabaseHas('tag_translations', [
                'tag_id' => $tagId,
                'locale' => 'fa',
                'name'   => $nameFa,
            ]);
            $this->assertDatabaseHas('tag_translations', [
                'tag_id' => $tagId,
                'locale' => 'en',
                'name'   => $nameEn,
            ]);
        }

        // Verify active slugs exist in central slugs table
        if (Schema::hasTable('slugs')) {
            $this->assertDatabaseHas('slugs', [
                'model_id' => $tagId,
                'locale'   => 'fa',
                'status'   => 'active',
            ]);
            $this->assertDatabaseHas('slugs', [
                'model_id' => $tagId,
                'locale'   => 'en',
                'status'   => 'active',
            ]);
        }
    }

    #[Test]
    public function it_allows_authenticated_user_to_quick_store_single_locale_tag(): void
    {
        $user = $this->createAdminUser();
        $unique = uniqid();
        $nameFa = 'سئو محلی ' . $unique;

        $response = $this->actingAs($user)->postJson(route('admin.articles.tags.quick-store'), [
            'name_fa' => $nameFa,
            'name_en' => '',
        ]);

        $response->assertStatus(201);
        $tagId = $response->json('id');
        $this->assertTrue(Str::isUuid($tagId));
        $this->assertEquals($nameFa, $response->json('label'), 'Single locale tag label should be the name without parentheses');
    }

    #[Test]
    public function it_validates_required_name_fa_on_quick_store(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->postJson(route('admin.articles.tags.quick-store'), [
            'name_fa' => '',
            'name_en' => 'English Only',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name_fa']);
    }

    #[Test]
    public function it_denies_unauthenticated_user_from_quick_storing_tags(): void
    {
        $response = $this->postJson(route('admin.articles.tags.quick-store'), [
            'name_fa' => 'تگ تستی',
        ]);

        $this->assertTrue(
            in_array($response->status(), [302, 401, 403], true),
            'Unauthenticated request must be denied with 302, 401, or 403 status.'
        );
    }

    #[Test]
    public function it_formats_bilingual_labels_in_get_all_tags_for_select_and_get_selected_tags(): void
    {
        /** @var ArticleTagProviderInterface $provider */
        $provider = app(ArticleTagProviderInterface::class);

        $unique = uniqid();
        $faName = 'توسعه وب ' . $unique;
        $enName = 'Web Development ' . $unique;

        $tagId = $provider->createTag([
            'fa' => ['name' => $faName],
            'en' => ['name' => $enName],
        ]);

        $allTags = $provider->getAllTagsForSelect();
        $tagMap = [];
        foreach ($allTags as $t) {
            $tagMap[$t['id']] = $t['name'];
        }

        $this->assertArrayHasKey($tagId, $tagMap);
        $this->assertEquals("{$faName} ({$enName})", $tagMap[$tagId]);

        $selected = $provider->getSelectedTagsForArticle([$tagId]);
        $this->assertCount(1, $selected);
        $this->assertEquals($tagId, $selected[0]['id']);
        $this->assertEquals("{$faName} ({$enName})", $selected[0]['name']);
    }

    #[Test]
    public function it_reuses_existing_tag_when_same_name_is_quick_stored(): void
    {
        $user = $this->createAdminUser();
        $unique = uniqid();
        $nameFa = 'برندینگ ' . $unique;
        $nameEn = 'Branding ' . $unique;

        $first = $this->actingAs($user)->postJson(route('admin.articles.tags.quick-store'), [
            'name_fa' => $nameFa,
            'name_en' => '',
        ]);
        $first->assertStatus(201);
        $firstId = $first->json('id');

        // Store again with same Persian name and add English name
        $second = $this->actingAs($user)->postJson(route('admin.articles.tags.quick-store'), [
            'name_fa' => $nameFa,
            'name_en' => $nameEn,
        ]);
        $second->assertStatus(201);
        $secondId = $second->json('id');

        $this->assertEquals($firstId, $secondId, 'Quick-store should reuse existing tag entity UUID for identical name');
    }

    #[Test]
    public function it_handles_storing_existing_tag_with_slug_histories_without_foreign_key_violation(): void
    {
        $user = $this->createAdminUser();
        $superAdmin = \Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel::firstOrCreate([
            'name' => 'super admin',
            'guard_name' => 'web',
        ]);
        $user->assignRole($superAdmin);

        $unique = uniqid();
        $nameFa = 'دیجیتال مارکتینگ ' . $unique;
        $nameEn = 'Digital Marketing ' . $unique;

        $response = $this->actingAs($user)->post(route('admin.articles.tags.store'), [
            'name' => $nameFa,
            'en_name' => $nameEn,
            'slug' => 'digital-marketing-' . $unique,
            'en_slug' => 'en-digital-marketing-' . $unique,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.articles.tags.index'));

        // Find the slug record in central slugs table
        $slugRow = DB::table('slugs')
            ->where('slug', 'like', "%{$unique}%")
            ->where('locale', 'en')
            ->first();

        $this->assertNotNull($slugRow);

        // Add a slug history record referencing this slug's ID
        if (Schema::hasTable('slug_histories')) {
            DB::table('slug_histories')->insert([
                'id' => (string) Str::uuid(),
                'slug_id' => $slugRow->id,
                'old_slug' => 'old-digital-marketing-' . $unique,
                'new_slug' => $slugRow->slug,
                'locale' => 'en',
                'model_type' => 'tag',
                'model_id' => $slugRow->model_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Now post again for the same tag name (as occurred in user's scenario)
        $secondResponse = $this->actingAs($user)->post(route('admin.articles.tags.store'), [
            'name' => $nameFa,
            'en_name' => $nameEn,
            'slug' => 'digital-marketing-' . $unique,
            'en_slug' => 'en-digital-marketing-' . $unique,
        ]);

        $secondResponse->assertSessionHasNoErrors();
        $secondResponse->assertRedirect(route('admin.articles.tags.index'));

        // Verify the slug ID in slugs was NOT altered
        $newSlugRow = DB::table('slugs')->where('id', $slugRow->id)->first();
        $this->assertNotNull($newSlugRow);
        $this->assertEquals($slugRow->id, $newSlugRow->id);
    }
}
