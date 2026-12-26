<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class ArticleTrashAndForceDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionTableSeeder::class);
    }

    private function createArticleEditorUser(): UserModel
    {
        $user = UserModel::factory()->create();
        PermissionModel::firstOrCreate(
            ['name' => 'manage articles', 'guard_name' => 'web'],
            ['id' => (string) Str::uuid()]
        );
        $user->givePermissionTo('manage articles');

        return $user;
    }

    public function test_unprivileged_user_cannot_force_delete_or_restore_article(): void
    {
        $regularUser = UserModel::factory()->create();
        $article = ArticleModel::create([
            'id' => (string) Str::uuid(),
            'title' => 'Locked Article',
            'slug' => 'locked-article',
            'body' => 'Body',
            'status' => 'draft',
            'author_id' => $regularUser->id,
        ]);
        $article->delete();

        $this->actingAs($regularUser, 'web')
            ->delete(route('admin.articles.force-delete', $article->id))
            ->assertStatus(403);

        $this->actingAs($regularUser, 'web')
            ->post(route('admin.articles.restore', $article->id))
            ->assertStatus(403);
    }

    public function test_authorized_user_can_restore_and_force_delete_trashed_article_via_policy(): void
    {
        $editor = $this->createArticleEditorUser();

        $article = ArticleModel::create([
            'id' => (string) Str::uuid(),
            'title' => 'Trashed Article',
            'slug' => 'trashed-article',
            'body' => 'Body',
            'status' => 'draft',
            'author_id' => $editor->id,
        ]);
        $article->delete();

        $this->actingAs($editor, 'web')
            ->post(route('admin.articles.restore', $article->id))
            ->assertRedirect(route('admin.articles.trash'));

        $this->assertNull(ArticleModel::withTrashed()->find($article->id)?->deleted_at);

        $article->delete();

        $this->actingAs($editor, 'web')
            ->delete(route('admin.articles.force-delete', $article->id))
            ->assertRedirect(route('admin.articles.trash'))
            ->assertSessionHas('success');

        $this->assertNull(ArticleModel::withTrashed()->find($article->id));
    }
}
