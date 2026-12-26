<?php

declare(strict_types=1);

namespace Studiobarg\Article\Tests\Standalone;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Commands\UpdateArticleCommand;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Application\Services\ArticleLifecycle;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\Category\Application\Commands\CreateCategoryCommand;
use Studiobarg\Category\Application\Handlers\CreateCategoryHandler;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

/** Runs only inside the disposable Laravel fixture (not the existing site's database). */
final class ArticlePackageTest extends TestCase
{
    public function test_bilingual_editorial_and_seo_core_runs_without_studiobarg_host(): void
    {
        if (getenv('STUDIOBARG_ARTICLE_FIXTURE') !== '1' || is_dir(base_path('modules/studiobarg'))) {
            $this->markTestSkipped('Requires the disposable, pre-migrated package fixture.');
        }
        app()->setLocale('fa');
        $this->assertFalse(class_exists(\Studiobarg\Service\Infrastructure\Models\ServiceModel::class));
        $this->assertFalse(class_exists(\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::class));
        $this->assertFalse(Schema::hasTable('article_service'));
        $this->assertFalse(Schema::hasTable('article_portfolio'));
        $this->assertFalse(ArticleContentLinks::available());
        $this->assertFalse(Route::has('admin.articles.index'));
        $this->assertFalse(Route::has('articles.show'));
        $this->assertFalse(Route::has('admin.tags.index'));
        $this->assertTrue(Route::has('api.articles.index'));
        $this->assertSame(ArticleModel::class, config('seo.seoables.article.model'));

        $author = UserModel::factory()->create();
        $manager = UserModel::factory()->create();
        $permission = config('permission.models.permission');
        foreach (['manage articles', 'manage content', 'manage own post'] as $name) {
            $permission::findOrCreate($name, 'web');
        }
        $author->givePermissionTo('manage own post');
        $manager->givePermissionTo('manage articles');

        $categoryId = app(CreateCategoryHandler::class)->handle(new CreateCategoryCommand(
            Context::fromString('blog'), null, true,
            ['fa' => ['name' => 'مقالات آزمایشی'], 'en' => ['name' => 'Fixture articles']]
        ));
        $created = app(CommandBusInterface::class)->dispatch(new CreateArticleCommand(
            title: 'مقاله آزمایشی',
            body: '<p>متن مقاله آزمایشی برای بررسی استقلال پکیج.</p>',
            slug: 'portable-article-fa',
            titleEn: 'Portable article',
            slugEn: 'portable-article-en',
            bodyHtmlEn: '<p>This article is published from an isolated Laravel project.</p>',
            authorId: (string) $author->id,
            categoryId: $categoryId,
            tags: ['portability'],
            seoData: ['fa' => ['meta_title' => 'Portable SEO', 'robots' => 'index,follow']],
            localizedFaqs: ['fa' => [['question' => 'سوال آزمایشی', 'answer' => 'پاسخ آزمایشی']]],
        ));
        $article = ArticleModel::query()->findOrFail($created->id);
        $this->assertSame('draft', $article->status);
        $this->assertSame($categoryId, $article->category()->firstOrFail()->id);
        $this->assertSame((string) $author->id, (string) $article->author()->firstOrFail()->id);
        $this->assertSame('Portable article', $article->translations()->where('locale', 'en')->value('title'));
        $this->assertSame('portable-article-fa', $article->getSlugForLocale('fa', false));
        $this->assertSame('portable-article-en', $article->getSlugForLocale('en', false));
        $this->assertSame(1, $article->tags()->count());
        $this->assertGreaterThan(0, $article->revisions()->count());
        $this->assertDatabaseHas('seo_meta', ['model_id' => $article->id, 'locale' => 'fa', 'context' => 'article']);
        $this->assertSame('سوال آزمایشی', app(ArticleFaqs::class)->items($article->id, 'fa')[0]['question']);
        $this->assertSame(['services' => [], 'portfolios' => []],
            app(RelatedContentQueryInterface::class)->forArticle($article->id, 'fa'));

        app(CommandBusInterface::class)->dispatch(new UpdateArticleCommand(
            id: $article->id,
            translations: ['en' => ['title' => 'Edited portable article', 'slug' => 'portable-article-en',
                'body_html' => '<p>Updated portable content.</p>']],
            editorId: (string) $author->id,
        ));
        $article->refresh();
        $this->assertSame('Edited portable article', $article->translations()->where('locale', 'en')->value('title'));
        $this->assertSame('portable-article-en', $article->getSlugForLocale('en', false));
        $this->assertSame(1, $article->tags()->count());
        $this->assertGreaterThan(1, $article->revisions()->count());

        // In a headless installation without a consumer-owned page route, no URL or
        // indexable sitemap state is invented. Public article API remains separate.
        $state = app(ArticleSeoStateQuery::class)->forArticle($article)['fa'];
        $this->assertNull($state->selfUrl);
        $this->assertFalse($state->shouldIncludeInSitemap());
        $this->getJson(route('api.articles.index'))->assertOk()->assertJsonCount(0, 'data');
        $this->postJson(route('api.articles.store'), ['title' => 'Unauthorized'])->assertUnauthorized();

        // The consuming site owns actual public routes and rendering. Use named
        // fixture routes solely to verify the URL contract and the workflow.
        Route::get('/{locale}/articles', fn () => response()->json([]))->name('articles.index');
        Route::get('/{locale}/articles/{article}', fn () => response('', 204))->name('articles.show');
        Route::getRoutes()->refreshNameLookups();

        $lifecycle = app(ArticleLifecycle::class);
        $this->assertFalse(Gate::forUser($author)->allows('publish', $article));
        $lifecycle->transition($article->id, 'submit', $author);
        $lifecycle->transition($article->id, 'publish', $manager);
        $article->refresh();
        $this->assertSame('published', $article->status);
        $state = app(ArticleSeoStateQuery::class)->forArticle($article)['fa'];
        $this->assertTrue($state->shouldIncludeInSitemap());
        $this->assertStringEndsWith('/fa/articles/portable-article-fa', $state->selfUrl);
        $this->getJson(route('api.articles.index'))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $article->id);

        if (DB::getDriverName() === 'mysql') {
            // The schema is not rolled back after the fixture test. Explicitly
            // verify that the legacy UUID downgrade rejects loss before any DDL.
            $foreignKeys = Schema::getForeignKeys('slug_history');
            $migration = require base_path('vendor/studiobarg/seo/src/Infrastructure/Persistence/Migrations/2026_11_22_000001_alter_seo_meta_and_slug_history_to_uuid.php');
            try {
                $migration->down();
                $this->fail('A populated UUID table must not be narrowed.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('Cannot roll back SEO UUID columns', $exception->getMessage());
            }
            $this->assertSame($foreignKeys, Schema::getForeignKeys('slug_history'));
            $this->assertDatabaseHas('seo_meta', ['model_id' => $article->id, 'locale' => 'fa']);
        }
    }
}
