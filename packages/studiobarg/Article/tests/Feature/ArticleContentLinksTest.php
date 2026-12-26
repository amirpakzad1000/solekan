<?php

declare(strict_types=1);

namespace Studiobarg\Article\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Commands\UpdateArticleCommand;
use Studiobarg\Article\Application\Handlers\CreateArticleHandler;
use Studiobarg\Article\Application\Handlers\UpdateArticleHandler;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\Article\Presentation\Http\Requests\Concerns\ArticleContentLinkRules;
use Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface;
use Tests\TestCase;

final class ArticleContentLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_links_have_priority_and_real_service_relations_provide_reverse_links(): void
    {
        app()->setLocale('fa');
        $article = $this->article();
        $manual = $this->service(order: 100);
        $tagged = $this->service(order: 1);
        $unrelated = $this->service(order: 0);
        $draft = $this->service(status: 'draft');
        $wrongLocale = $this->service(locale: 'en');
        $deleted = $this->service();
        DB::table('services')->where('id', $deleted)->update(['deleted_at' => now()]);
        $manualProject = $this->portfolio();
        $linkedProject = $this->portfolio();
        $draftProject = $this->portfolio(active: false);
        $unrelatedProject = $this->portfolio();
        $draftServiceProject = $this->portfolio();
        $this->linkProject($linkedProject, $tagged);
        $this->linkProject($draftServiceProject, $draft);
        $this->linkProject($unrelatedProject, $unrelated);
        $this->sharedTag($article, [$tagged, $draft, $wrongLocale, $deleted]);

        app(ArticleContentLinks::class)->sync($article, [$manual], [$manualProject, $draftProject]);
        $query = app(RelatedContentQueryInterface::class);
        $cards = $query->forArticle($article, 'fa', 6);

        self::assertSame([$manual, $tagged], array_column($cards['services'], 'id'));
        self::assertSame([$manualProject, $linkedProject], array_column($cards['portfolios'], 'id'));
        self::assertSame([$manual], array_column($query->forArticle($article, 'fa', 1)['services'], 'id'));
        self::assertSame([$article], array_column($query->forService($manual, 'fa'), 'id'));
        self::assertSame([$article], array_column($query->forService($tagged, 'fa'), 'id'));
        self::assertSame([$article], array_column($query->forPortfolio($manualProject, 'fa'), 'id'));
        self::assertSame([$article], array_column($query->forPortfolio($linkedProject, 'fa'), 'id'));
        self::assertSame([], $query->forService($unrelated, 'fa'));
        self::assertSame([], $query->forPortfolio($draftServiceProject, 'fa'));
        self::assertSame([], $query->forPortfolio($unrelatedProject, 'fa'));
        self::assertSame([], $query->forPortfolio($draftProject, 'fa'));
        self::assertSame([], $query->forArticle($article, 'en')['services']);
    }

    public function test_category_matching_uses_the_same_id_and_never_just_a_similar_title(): void
    {
        $article = $this->article();
        $same = $this->service();
        $different = $this->service();
        $category = (string) Str::uuid();
        $otherCategory = (string) Str::uuid();
        DB::table('categories')->insert([
            ['id' => $category, 'type' => 'service', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $otherCategory, 'type' => 'service', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('articles')->where('id', $article)->update(['category_id' => $category]);
        DB::table('services')->where('id', $same)->update(['category_id' => $category]);
        DB::table('services')->where('id', $different)->update(['category_id' => $otherCategory]);
        DB::table('service_translations')->whereIn('service_id', [$same, $different])->update(['title' => 'Same title']);
        $query = app(RelatedContentQueryInterface::class);
        self::assertSame([$same], array_column($query->forArticle($article, 'fa')['services'], 'id'));
        self::assertSame([$article], array_column($query->forService($same, 'fa'), 'id'));
        self::assertSame([], $query->forService($different, 'fa'));
    }

    public function test_reverse_links_respect_publication_translation_active_slug_and_soft_deletion(): void
    {
        $service = $this->service();
        $portfolio = $this->portfolio();
        $this->linkProject($portfolio, $service);
        $public = $this->article();
        $badArticles = [
            $this->article(status: 'draft'),
            $this->article(publishedAt: now()->addDay()->toDateTimeString()),
            $this->article(translationStatus: 'needs_review'),
            $this->article(locale: 'en'),
            $this->article(slugStatus: 'inactive'),
        ];
        $deleted = $this->article();
        DB::table('articles')->where('id', $deleted)->update(['deleted_at' => now()]);
        foreach (array_merge([$public, $deleted], $badArticles) as $article) {
            app(ArticleContentLinks::class)->sync($article, [$service], [$portfolio]);
        }
        $query = app(RelatedContentQueryInterface::class);
        self::assertSame([$public], array_column($query->forService($service, 'fa', 6), 'id'));
        self::assertSame([$public], array_column($query->forPortfolio($portfolio, 'fa', 6), 'id'));
        self::assertSame(route('articles.show', ['locale' => 'fa', 'article' => 'link-' . $public]), $query->forService($service, 'fa')[0]['url']);

        // Live visibility: no cross-module cache can keep an unpublished article linked.
        DB::table('articles')->where('id', $public)->update(['status' => 'draft']);
        self::assertSame([], $query->forService($service, 'fa'));
        self::assertSame([], $query->forPortfolio($portfolio, 'fa'));
    }

    public function test_editor_validation_and_command_handlers_preserve_or_clear_explicit_choices(): void
    {
        $service = $this->service();
        $project = $this->portfolio();
        $rules = ArticleContentLinkRules::rules();
        self::assertTrue(Validator::make(['related_content_present' => 1, 'related_service_ids' => [$service]], $rules)->passes());
        self::assertTrue(Validator::make(['related_service_ids' => [$service]], $rules)->fails());
        self::assertTrue(Validator::make(['related_content_present' => 1, 'related_service_ids' => [$service, $service]], $rules)->fails());
        self::assertTrue(Validator::make(['related_content_present' => 1, 'related_portfolio_ids' => [(string) Str::uuid()]], $rules)->fails());

        $created = app(CreateArticleHandler::class)->handle(new CreateArticleCommand(
            title: 'Linked article', body: '<p>Text</p>', slug: 'linked-' . Str::uuid(),
            relatedServiceIds: [$service], relatedPortfolioIds: [$project],
        ));
        $id = (string) $created->id;
        $this->assertDatabaseHas('article_service', ['article_id' => $id, 'service_id' => $service]);
        $this->assertDatabaseHas('article_portfolio', ['article_id' => $id, 'portfolio_id' => $project]);
        $options = app(ArticleContentLinks::class)->editorOptions($id);
        self::assertSame([$service], $options['selectedServices']);
        self::assertSame([$project], $options['selectedPortfolios']);

        app(UpdateArticleHandler::class)->handle(new UpdateArticleCommand(id: $id));
        $this->assertDatabaseHas('article_service', ['article_id' => $id, 'service_id' => $service]);
        app(UpdateArticleHandler::class)->handle(new UpdateArticleCommand(id: $id, relatedServiceIds: []));
        $this->assertDatabaseMissing('article_service', ['article_id' => $id, 'service_id' => $service]);
        $this->assertDatabaseHas('article_portfolio', ['article_id' => $id, 'portfolio_id' => $project]);
    }

    public function test_shared_link_view_is_escaped_and_omitted_when_empty(): void
    {
        $empty = view('Common::partials.related-content', ['links' => [], 'heading' => 'Related', 'headingId' => 'test-links'])->render();
        self::assertSame('', trim($empty));
        $html = view('Common::partials.related-content', [
            'links' => [['id' => 'id', 'title' => '<script>alert(1)</script>', 'url' => '/fa/articles/example']],
            'heading' => 'Related articles', 'headingId' => 'test-links',
        ])->render();
        self::assertStringContainsString('href="/fa/articles/example"', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    private function article(string $status = 'published', string $locale = 'fa', string $translationStatus = 'ready', string $slugStatus = 'active', ?string $publishedAt = null): string
    {
        $id = (string) Str::uuid();
        DB::table('articles')->insert(['id' => $id, 'status' => $status, 'published_at' => $publishedAt ?? now()->subDay(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('article_translations')->insert(['id' => (string) Str::uuid(), 'article_id' => $id, 'locale' => $locale, 'title' => 'Article ' . $id, 'translation_status' => $translationStatus, 'created_at' => now(), 'updated_at' => now()]);
        $this->slug('article', $id, $locale, $slugStatus);
        return $id;
    }

    private function service(string $status = 'published', string $locale = 'fa', int $order = 1): string
    {
        $id = (string) Str::uuid();
        DB::table('services')->insert(['id' => $id, 'status' => $status, 'order' => $order, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('service_translations')->insert(['service_id' => $id, 'locale' => $locale, 'title' => 'Service ' . $id, 'description' => 'Description', 'created_at' => now(), 'updated_at' => now()]);
        $this->slug('service', $id, $locale);
        return $id;
    }

    private function portfolio(bool $active = true): string
    {
        $id = (string) Str::uuid();
        DB::table('portfolios')->insert(['id' => $id, 'title' => 'Project ' . $id, 'status' => $active, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('portfolio_translations')->insert(['id' => (string) Str::uuid(), 'portfolio_id' => $id, 'locale' => 'fa', 'title' => 'Project ' . $id, 'created_at' => now(), 'updated_at' => now()]);
        $this->slug('portfolio', $id, 'fa');
        return $id;
    }

    private function sharedTag(string $article, array $services): void
    {
        $tag = (string) Str::uuid();
        DB::table('tags')->insert(['id' => $tag, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('article_tag')->insert(['article_id' => $article, 'tag_id' => $tag]);
        foreach ($services as $service) {
            DB::table('service_tag')->insert(['service_id' => $service, 'tag_id' => $tag]);
        }
    }

    private function linkProject(string $portfolio, string $service): void
    {
        DB::table('portfolio_service')->insert(['portfolio_id' => $portfolio, 'service_id' => $service, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function slug(string $type, string $id, string $locale, string $status = 'active'): void
    {
        DB::table('slugs')->insert(['id' => (string) Str::uuid(), 'model_type' => $type, 'model_id' => $id, 'locale' => $locale, 'slug' => 'link-' . $id, 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
    }
}
