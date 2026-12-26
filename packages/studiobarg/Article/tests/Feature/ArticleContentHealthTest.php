<?php

declare(strict_types=1);

namespace Studiobarg\Article\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleContentHealth;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\Article\Infrastructure\Services\ArticleInternalLinkSuggestions;
use Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class ArticleContentHealthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'https://studiobarg.test',
            'article.content_health.review_after_days' => 180,
            'seo.sitemap.auto_regenerate.enabled' => false,
            'article.cache.enabled' => false,
            'auth.providers.users.model' => UserModel::class,
            'auth.defaults.guard' => 'web',
        ]);
        URL::forceRootUrl('https://studiobarg.test');
        URL::forceScheme('https');
        Storage::fake('public');
        $this->withoutVite();
    }

    public function test_uses_saved_editorjs_content_and_never_falls_back_to_another_language(): void
    {
        $article = $this->article('editor', title: 'مقاله واقعی', old: true);
        DB::table('article_translations')->where('article_id', $article->id)->update([
            'body_html' => '<p>Legacy outdated text</p>',
            'body_delta' => json_encode(['blocks' => [
                ['type' => 'header', 'data' => ['text' => 'عنوان بخش', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'متن واقعی و <a href="/fa/services/example">خدمت</a>']],
            ]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'updated_at' => now()->subDays(200),
        ]);

        $health = app(ArticleContentHealth::class);
        $fa = $health->forArticles(collect([$article]), 'fa')[$article->id];
        self::assertStringContainsString('متن واقعی', $fa->body->text);
        self::assertStringNotContainsString('Legacy outdated text', $fa->body->text);
        self::assertSame(['/fa/services/example'], $fa->body->internalPaths);
        self::assertSame(1, $fa->body->subheadings);
        self::assertSame(80, $fa->score);
        self::assertTrue($fa->reviewDue);
        self::assertTrue($fa->seo->shouldIncludeInSitemap());

        DB::table('articles')->where('id', $article->id)->update(['views' => 999, 'updated_at' => now()]);
        $again = $health->forArticles(collect([$article->fresh()]), 'fa')[$article->id];
        self::assertSame($fa->lastModified, $again->lastModified);
        $english = $health->forArticles(collect([$article->fresh()]), 'en')[$article->id];
        self::assertSame('missing', $english->translationStatus);
        self::assertSame('', $english->title);
        self::assertSame(0, $english->score);
        self::assertNull($english->seo);
    }

    public function test_suggestions_use_real_relations_ignore_existing_links_and_exclude_nonindexable_articles(): void
    {
        $tag = (string) Str::uuid();
        DB::table('tags')->insert(['id' => $tag, 'created_at' => now(), 'updated_at' => now()]);
        $source = $this->article('source', status: 'draft', title: 'Source draft');
        DB::table('article_translations')->where('article_id', $source->id)->update([
            'body_html' => '<p>Read Design Guide and <a href="/fa/articles/already-fa?source=x#part">the previous guide</a>.</p>',
        ]);
        $valid = $this->article('valid', title: 'Design Guide');
        $categoryGuide = $this->article('category-guide', title: 'Category guide');
        $sharedService = $this->article('shared-service', title: 'Shared service topic');
        $category = (string) Str::uuid();
        DB::table('categories')->insert(['id' => $category, 'type' => 'blog', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('articles')->whereIn('id', [$source->id, $categoryGuide->id])->update(['category_id' => $category]);
        $already = $this->article('already');
        $draft = $this->article('draft', status: 'draft');
        $pending = $this->article('pending', translationStatus: 'needs_review');
        $otherLanguage = $this->article('english-only', locale: 'en');
        $unrelated = $this->article('unrelated');
        $noindex = $this->article('noindex');
        $canonical = $this->article('canonical');
        $inactiveSlug = $this->article('inactive');
        $deleted = $this->article('deleted');
        $future = $this->article('future');
        $noindex->saveArticleSeo(['fa' => ['robots' => 'noindex,follow']]);
        $canonical->saveArticleSeo(['fa' => ['canonical' => 'https://studiobarg.test/fa/articles/valid-fa']]);
        DB::table('slugs')->where('model_id', $inactiveSlug->id)->update(['status' => 'inactive']);
        DB::table('articles')->where('id', $deleted->id)->update(['deleted_at' => now()]);
        DB::table('articles')->where('id', $future->id)->update(['published_at' => now()->addDay()]);

        foreach ([$source, $valid, $already, $draft, $pending, $otherLanguage, $noindex, $canonical, $inactiveSlug, $deleted, $future] as $article) {
            DB::table('article_tag')->insert(['article_id' => $article->id, 'tag_id' => $tag]);
        }

        // Real Phase 3 editorial links can be suggested while the source remains a draft.
        $service = (string) Str::uuid();
        $portfolio = (string) Str::uuid();
        DB::table('services')->insert(['id' => $service, 'status' => 'published', 'order' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('service_translations')->insert(['service_id' => $service, 'locale' => 'fa', 'title' => 'Related service', 'description' => 'Description', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('portfolios')->insert(['id' => $portfolio, 'title' => 'Project', 'status' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('portfolio_translations')->insert(['id' => (string) Str::uuid(), 'portfolio_id' => $portfolio, 'locale' => 'fa', 'title' => 'Related portfolio', 'created_at' => now(), 'updated_at' => now()]);
        $this->slug('service', $service, 'fa', 'related-service');
        $this->slug('portfolio', $portfolio, 'fa', 'related-portfolio');
        app(ArticleContentLinks::class)->sync((string) $source->id, [$service], [$portfolio]);
        app(ArticleContentLinks::class)->sync((string) $sharedService->id, [$service], []);

        $source = $source->fresh();
        $report = app(ArticleContentHealth::class)->forArticles(collect([$source]), 'fa')[$source->id];
        $before = DB::table('article_translations')->where('article_id', $source->id)->first()->body_html;
        $suggestions = app(ArticleInternalLinkSuggestions::class)->forArticle($source, 'fa', $report->body);
        $articles = array_values(array_filter($suggestions, fn ($item) => $item['kind'] === 'article'));
        self::assertSame(['Design Guide', 'Shared service topic', 'Category guide'], array_column($articles, 'title'));
        self::assertContains('shared_services', $articles[1]['reasons']);
        self::assertContains('shared_category', $articles[2]['reasons']);
        self::assertTrue($articles[0]['phraseMatch']);
        self::assertContains('shared_tags', $articles[0]['reasons']);
        self::assertContains('service', array_column($suggestions, 'kind'));
        self::assertContains('portfolio', array_column($suggestions, 'kind'));
        self::assertSame(['services' => [], 'portfolios' => []], app(RelatedContentQueryInterface::class)->forArticle((string) $source->id, 'fa'));
        self::assertSame($before, DB::table('article_translations')->where('article_id', $source->id)->first()->body_html);
    }

    public function test_author_routes_are_read_only_scoped_and_language_filters_work(): void
    {
        $this->seed(RolePermissionTableSeeder::class);
        $author = UserModel::factory()->create();
        $author->assignRole('author');
        $other = UserModel::factory()->create();
        $other->assignRole('author');

        $own = $this->article('own', title: 'My saved article', authorId: (string) $author->id, old: true);
        $foreign = $this->article('other', title: 'Other private article', status: 'draft', authorId: (string) $other->id);
        $index = route('admin.articles.health.index', ['language' => 'fa', 'review' => 'due']);
        $show = route('admin.articles.health.show', ['article' => $own->id, 'language' => 'fa']);

        self::assertContains($this->get($index)->getStatusCode(), [302, 401, 403]);
        $this->actingAs($author, 'web')->get($index)->assertOk()
            ->assertViewHas('articles', fn ($list) => $list->getCollection()->pluck('id')->all() === [$own->id])
            ->assertSee('My saved article')->assertDontSee('Other private article');
        $this->get(route('admin.articles.health.index', ['language' => 'fa']))
            ->assertOk()->assertViewHas('articles', fn ($list) => $list->getCollection()->pluck('id')->all() === [$own->id]);
        $this->get($show)->assertOk()->assertViewHas('report', fn ($report) => $report->articleId === (string) $own->id);
        $this->get(route('admin.articles.health.show', ['article' => $foreign->id]))->assertForbidden();
        $this->get(route('admin.articles.health.index', ['language' => 'en', 'translation' => 'missing']))
            ->assertOk()->assertViewHas('reports', fn ($reports) => count($reports) === 1 && $reports[$own->id]->translationStatus === 'missing');
    }

    private function article(
        string $key, string $title = 'Article title', string $status = 'published',
        string $locale = 'fa', string $translationStatus = 'ready', ?string $authorId = null, bool $old = false,
    ): ArticleModel {
        $id = (string) Str::uuid();
        $date = now()->subDays($old ? 210 : 5);
        DB::table('articles')->insert([
            'id' => $id, 'author_id' => $authorId, 'status' => $status,
            'published_at' => $status === 'published' ? $date : null,
            'created_at' => $date, 'updated_at' => $date,
        ]);
        DB::table('article_translations')->insert([
            'id' => (string) Str::uuid(), 'article_id' => $id, 'locale' => $locale,
            'title' => $title, 'excerpt' => 'Saved summary', 'body_html' => '<p>Saved body</p>',
            'translation_status' => $translationStatus, 'translation_provider' => 'manual',
            'created_at' => $date, 'updated_at' => $date,
        ]);
        $this->slug('article', $id, $locale, $key . '-' . $locale);
        return ArticleModel::findOrFail($id);
    }

    private function slug(string $type, string $id, string $locale, string $slug): void
    {
        DB::table('slugs')->insert([
            'id' => (string) Str::uuid(), 'model_type' => $type, 'model_id' => $id,
            'locale' => $locale, 'slug' => $slug, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
