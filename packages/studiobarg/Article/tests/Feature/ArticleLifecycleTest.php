<?php

declare(strict_types=1);

namespace Studiobarg\Article\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\Article\Application\Services\ArticleRevisionHistory;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class ArticleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'https://studiobarg.test',
            'article.cache.enabled' => false,
            'seo.sitemap.auto_regenerate.enabled' => false,
            'auth.providers.users.model' => UserModel::class,
            'auth.defaults.guard' => 'web',
        ]);
        app()->setLocale('fa');
        $this->seed(RolePermissionTableSeeder::class);
    }

    public function test_author_cannot_bypass_review_or_inspect_another_authors_history(): void
    {
        $author = $this->user();
        $other = $this->user();
        $article = $this->article($author);
        $foreign = $this->article($other);
        $this->actingAs($author, 'web');
        $this->get(route('admin.articles.workflow.index'))->assertOk()
            ->assertViewHas('articles', fn ($list) => $list->getCollection()->pluck('id')->all() === [$article->id]);
        $this->get(route('admin.articles.workflow.show', $foreign->id))->assertForbidden();
        $this->patch(route('admin.articles.workflow.transition', $article->id), ['action' => 'publish'])->assertForbidden();
        $this->patch(route('admin.articles.update-status', $article->id), ['status' => 'published'])->assertForbidden();
        $this->post(route('admin.articles.store'), ['title' => 'Forged', 'body' => '<p>Text</p>', 'status' => 'published'])
            ->assertSessionHasErrors('status');
        $this->put(route('admin.articles.update', $article->id), ['title' => 'Forged', 'body' => '<p>Text</p>', 'status' => 'published'])
            ->assertSessionHasErrors('status');
        $this->patch(route('admin.articles.workflow.transition', $article->id), ['action' => 'submit'])->assertRedirect();
        $this->assertSame('pending', $article->fresh()->status);
        $this->put(route('admin.articles.update', $article->id), ['title' => 'Changed', 'body' => '<p>Text</p>'])->assertForbidden();
        $this->assertDatabaseHas('article_revisions', ['article_id' => $article->id, 'locale' => null, 'created_by' => $author->id]);
    }

    public function test_approved_schedule_is_not_public_until_due_and_runs_once(): void
    {
        $author = $this->user();
        $manager = $this->user(true);
        $article = $this->article($author);
        $this->actingAs($author, 'web')->patch(route('admin.articles.workflow.transition', $article->id), ['action' => 'submit'])->assertRedirect();
        $this->actingAs($manager, 'web')->patch(route('admin.articles.workflow.transition', $article->id), [
            'action' => 'schedule', 'scheduled_at' => now()->addHour()->toDateTimeString(),
        ])->assertRedirect();
        $article->refresh();
        $this->assertSame('scheduled', $article->status);
        $this->assertSame((string) $manager->id, (string) $article->approved_by);
        $this->assertFalse(ArticleModel::published()->whereKey($article->id)->exists());
        $this->artisan('article:publish-scheduled')->assertSuccessful();
        $this->assertSame('scheduled', $article->fresh()->status);

        $this->travel(61)->minutes();
        $this->artisan('article:publish-scheduled')->assertSuccessful();
        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertNotNull($article->published_at);
        $this->assertNull($article->scheduled_at);
        $this->assertTrue(ArticleModel::published()->whereKey($article->id)->exists());
        $count = $article->revisions()->count();
        $this->artisan('article:publish-scheduled')->assertSuccessful();
        $this->assertSame($count, $article->revisions()->count());
        $this->travelBack();
    }

    public function test_readiness_is_checked_and_rejection_requires_a_note(): void
    {
        $author = $this->user();
        $manager = $this->user(true);
        $article = $this->article($author);
        $this->actingAs($author, 'web')->patch(route('admin.articles.workflow.translation', $article->id), [
            'locale' => 'fa', 'translation_status' => 'needs_review',
        ])->assertRedirect();
        $this->patch(route('admin.articles.workflow.transition', $article->id), ['action' => 'submit'])->assertRedirect();
        $this->actingAs($manager, 'web')->patch(route('admin.articles.workflow.transition', $article->id), ['action' => 'publish'])
            ->assertSessionHasErrors('action');
        $this->patch(route('admin.articles.workflow.transition', $article->id), ['action' => 'reject'])->assertSessionHasErrors('note');
        $this->patch(route('admin.articles.workflow.transition', $article->id), ['action' => 'reject', 'note' => 'Review required'])->assertRedirect();
        $this->assertSame('rejected', $article->fresh()->status);
    }

    public function test_revision_restore_is_scoped_deduplicated_and_keeps_routing(): void
    {
        $author = $this->user();
        $other = $this->user();
        $article = $this->article($author);
        $foreign = $this->article($other);
        $history = app(ArticleRevisionHistory::class);
        $history->capture($article, (string) $author->id, 'First');
        $history->capture($article, (string) $author->id, 'Unchanged');
        $first = $article->revisions()->firstOrFail();
        $this->assertSame(1, $article->revisions()->count());
        $history->capture($foreign, (string) $other->id, 'Foreign');
        $this->actingAs($author, 'web')->post(route('admin.articles.workflow.restore', [$article->id, $foreign->revisions()->firstOrFail()->id]))->assertNotFound();

        $this->put(route('admin.articles.update', $article->id), [
            'title' => 'Revised title', 'body' => '<p>Revised content</p>', 'status' => 'draft',
        ])->assertRedirect();
        $this->assertSame('Revised title', $article->fresh()->translationForLocale('fa')->title);
        $this->assertGreaterThan(1, $article->revisions()->count());
        $slug = $article->getSlugForLocale('fa', false);
        $this->post(route('admin.articles.workflow.restore', [$article->id, $first->id]))->assertRedirect();
        $article->refresh();
        $this->assertSame('Original title', $article->translationForLocale('fa')->title);
        $this->assertSame('needs_review', $article->translationForLocale('fa')->translation_status);
        $this->assertSame('draft', $article->status);
        $this->assertSame($slug, $article->getSlugForLocale('fa', false));
    }

    public function test_public_api_does_not_list_unpublished_articles_even_with_status_filter(): void
    {
        $author = $this->user();
        $draft = $this->article($author);
        $this->getJson(route('api.articles.index', ['status' => 'draft']))
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
        $scheduled = $this->article($author);
        $published = $this->article($author);
        $future = $this->article($author);
        $unready = $this->article($author);

        $categoryId = (string) Str::uuid();
        DB::table('categories')->insert([
            'id' => $categoryId, 'type' => 'blog', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('articles')->whereIn('id', [$draft->id, $scheduled->id, $published->id, $future->id, $unready->id])
            ->update(['category_id' => $categoryId]);
        DB::table('articles')->where('id', $scheduled->id)
            ->update(['status' => 'scheduled', 'scheduled_at' => now()->addHour()]);
        DB::table('articles')->whereIn('id', [$published->id, $unready->id])
            ->update(['status' => 'published', 'published_at' => now()->subHour()]);
        DB::table('articles')->where('id', $future->id)
            ->update(['status' => 'published', 'published_at' => now()->addHour()]);
        DB::table('article_translations')->where('article_id', $unready->id)
            ->update(['translation_status' => 'needs_review']);

        foreach ([
            route('api.articles.index', ['status' => 'draft', 'per_page' => 1]),
            route('api.articles.search', ['q' => 'Original title', 'per_page' => 1]),
            route('api.articles.by-category', ['categoryId' => $categoryId, 'per_page' => 1]),
        ] as $url) {
            $this->getJson($url)->assertOk()
                ->assertJsonPath('data.0.id', (string) $published->id)
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('meta.current_page', 1)
                ->assertJsonPath('meta.last_page', 1)
                ->assertJsonPath('meta.per_page', 1)
                ->assertJsonPath('meta.total', 1);
        }

        foreach (['api.articles.popular', 'api.articles.latest'] as $name) {
            $this->getJson(route($name))->assertOk()
                ->assertJsonPath('data.0.id', (string) $published->id)
                ->assertJsonCount(1, 'data');
        }
    }

    private function user(bool $manager = false): UserModel
    {
        $user = UserModel::factory()->create();
        $user->assignRole('author');
        if ($manager) {
            $user->givePermissionTo('manage articles');
        }
        return $user;
    }

    private function article(UserModel $author): ArticleModel
    {
        $id = (string) Str::uuid();
        DB::table('articles')->insert(['id' => $id, 'author_id' => $author->id, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('article_translations')->insert([
            'id' => (string) Str::uuid(), 'article_id' => $id, 'locale' => 'fa', 'title' => 'Original title',
            'body_html' => '<p>Original article text.</p>', 'translation_status' => 'ready',
            'translation_provider' => 'manual', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('slugs')->insert([
            'id' => (string) Str::uuid(), 'model_type' => 'article', 'model_id' => $id, 'locale' => 'fa',
            'slug' => 'workflow-' . $id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        return ArticleModel::findOrFail($id);
    }
}
