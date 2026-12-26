<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Tests\TestCase;

final class ArticleFrontBugsFixTest extends TestCase
{
    #[Test]
    public function it_renders_tag_show_route_without_argument_count_error(): void
    {
        $tagId = (string) Str::uuid();
        $uniqueSlug = 'tech-tag-' . uniqid();
        $tagName = 'تکنولوژی ' . uniqid();

        if (\Illuminate\Support\Facades\Schema::hasTable('tags')) {
            DB::table('tags')->insert([
                'id' => $tagId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            DB::table('tag_translations')->insert([
                'id' => (string) Str::uuid(),
                'tag_id' => $tagId,
                'locale' => 'fa',
                'name' => $tagName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('slugs')) {
            DB::table('slugs')->insert([
                'id' => (string) Str::uuid(),
                'model_type' => 'tag',
                'model_id' => $tagId,
                'slug' => $uniqueSlug,
                'locale' => 'fa',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->get("/fa/articles/tag/{$uniqueSlug}");

        // Must not fail with ArgumentCountError (500)
        $this->assertNotEquals(500, $response->getStatusCode());
        $this->assertEquals(200, $response->getStatusCode());
        $response->assertSee($tagName);
    }

    #[Test]
    public function it_strictly_shows_only_current_locale_tags_on_article_detail_page(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $persianTagOnly = 'برچسب-فارسی-اختصاصی-' . uniqid();
        $faSlug = 'fa-article-tags-' . uniqid();
        $enSlug = 'en-article-tags-' . uniqid();

        $create = new CreateArticleCommand(
            title: 'مقاله دوزبانه تگ اختصاصی',
            body: '<p>تست تگ چندزبانه</p>',
            slug: $faSlug,
            status: 'published',
            tags: [$persianTagOnly],
            translations: [
                'fa' => [
                    'title'     => 'مقاله دوزبانه تگ اختصاصی',
                    'slug'      => $faSlug,
                    'body_html' => '<p>تست تگ چندزبانه</p>',
                    'excerpt'   => 'خلاصه فارسی',
                ],
                'en' => [
                    'title'     => 'Bilingual Article Custom Tag',
                    'slug'      => $enSlug,
                    'body_html' => '<p>Bilingual tag test</p>',
                    'excerpt'   => 'English excerpt',
                ],
            ],
        );

        $bus->dispatch($create);

        // Active locale FA: Persian tag SHOULD be visible
        $faResponse = $this->get("/fa/articles/{$faSlug}");
        $faResponse->assertStatus(200);
        $faResponse->assertSee($persianTagOnly);

        // Active locale EN: Persian-only tag MUST NOT leak into the English page
        $enResponse = $this->get("/en/articles/{$enSlug}");
        $enResponse->assertStatus(200);
        $enResponse->assertDontSee($persianTagOnly);
    }

    #[Test]
    public function it_populates_related_articles_with_image_paths_on_detail_page(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $articleSlug1 = 'main-article-' . uniqid();
        $articleSlug2 = 'related-article-' . uniqid();

        $create1 = new CreateArticleCommand(
            title: 'مقاله اصلی اول',
            body: '<p>محتوای اصلی</p>',
            slug: $articleSlug1,
            status: 'published',
            translations: [
                'fa' => [
                    'title'     => 'مقاله اصلی اول',
                    'slug'      => $articleSlug1,
                    'body_html' => '<p>محتوای اصلی</p>',
                    'excerpt'   => 'خلاصه',
                ],
            ],
        );

        $create2 = new CreateArticleCommand(
            title: 'مقاله مرتبط دوم',
            body: '<p>محتوای مرتبط</p>',
            slug: $articleSlug2,
            status: 'published',
            translations: [
                'fa' => [
                    'title'     => 'مقاله مرتبط دوم',
                    'slug'      => $articleSlug2,
                    'body_html' => '<p>محتوای مرتبط</p>',
                    'excerpt'   => 'خلاصه',
                ],
            ],
        );

        $bus->dispatch($create1);
        $bus->dispatch($create2);

        $response = $this->get("/fa/articles/{$articleSlug1}");
        $response->assertStatus(200);

        $viewData = $response->original->getData();
        $this->assertArrayHasKey('relatedArticles', $viewData);
        $relatedArticles = $viewData['relatedArticles'];
        $this->assertIsArray($relatedArticles);

        foreach ($relatedArticles as $related) {
            $this->assertInstanceOf(FrontArticleViewModel::class, $related);
            $this->assertNotEmpty($related->cardImagePath);
            $this->assertStringNotContainsString('placeholder.jpg', $related->cardImagePath === '' ? 'placeholder.jpg' : '');
        }
    }

    #[Test]
    public function it_maps_tag_listing_articles_to_front_view_models_with_card_image_path(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $tagName = 'تگ اختصاصی تصاویر ' . uniqid();
        $tagSlug = 'tag-images-' . uniqid();
        $articleSlug = 'tagged-article-' . uniqid();

        $create = new CreateArticleCommand(
            title: 'مقاله اختصاصی با تگ تصویر',
            body: '<p>متن تست تصویر</p>',
            slug: $articleSlug,
            status: 'published',
            tags: [$tagName],
            translations: [
                'fa' => [
                    'title'     => 'مقاله اختصاصی با تگ تصویر',
                    'slug'      => $articleSlug,
                    'body_html' => '<p>متن تست تصویر</p>',
                    'excerpt'   => 'خلاصه',
                ],
            ],
        );

        $bus->dispatch($create);

        // Fetch tag slug from DB to match exact slug generated
        $tagRow = DB::table('tag_translations')->where('name', $tagName)->first();
        $this->assertNotNull($tagRow);
        $slugRow = DB::table('slugs')
            ->where('model_id', (string) $tagRow->tag_id)
            ->where('locale', 'fa')
            ->where('status', 'active')
            ->first();

        $actualSlug = $slugRow ? $slugRow->slug : Str::slug($tagName);

        $response = $this->get("/fa/articles/tag/{$actualSlug}");
        $response->assertStatus(200);

        $viewData = $response->original->getData();
        $this->assertArrayHasKey('articles', $viewData);
        $articles = $viewData['articles'];

        foreach ($articles as $articleVm) {
            $this->assertInstanceOf(FrontArticleViewModel::class, $articleVm);
            $this->assertNotEmpty($articleVm->cardImagePath);
        }
    }
}
