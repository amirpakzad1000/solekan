<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Infrastructure\Models\Tag;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Tests\TestCase;

final class TagResolutionTest extends TestCase
{
    #[Test]
    public function it_creates_slug_in_slugs_table_when_new_tag_is_ingested(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $tagLabel = 'تگ تستی منحصر ' . uniqid();
        $articleSlug = 'article-tags-' . uniqid();

        $create = new CreateArticleCommand(
            title: 'مقاله با تگ',
            body: '<p>تست تگ‌ها</p>',
            slug: $articleSlug,
            status: 'published',
            tags: [$tagLabel],
            translations: [
                'fa' => [
                    'title'     => 'مقاله با تگ',
                    'slug'      => $articleSlug,
                    'body_html' => '<p>تست تگ‌ها</p>',
                    'excerpt'   => 'خلاصه',
                ],
            ],
        );

        $article = $bus->dispatch($create);
        $this->assertNotNull($article);

        // Verify tag exists in tags or tag_translations
        if (\Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            $trans = DB::table('tag_translations')->where('name', $tagLabel)->first();
            $this->assertNotNull($trans, 'Tag translation should be created for new tag');

            // Verify slug was created in slugs table
            if (\Illuminate\Support\Facades\Schema::hasTable('slugs')) {
                $locale = (string) ($trans->locale ?? 'fa');
                $slugRow = DB::table('slugs')
                    ->where('model_id', (string) $trans->tag_id)
                    ->where('locale', $locale)
                    ->where('status', 'active')
                    ->first();

                $this->assertNotNull($slugRow, 'Active slug should be generated in slugs table for on-the-fly tag');
                $this->assertNotEmpty($slugRow->slug);
            }
        }
    }

    #[Test]
    public function it_renders_front_show_page_with_localized_tag_and_slug(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $tagLabel = 'لاراول پیشرفته ' . uniqid();
        $articleSlug = 'front-tag-test-' . uniqid();

        $create = new CreateArticleCommand(
            title: 'مقاله برای تست رندر تگ',
            body: '<p>متن تست</p>',
            slug: $articleSlug,
            status: 'published',
            tags: [$tagLabel],
            translations: [
                'fa' => [
                    'title'     => 'مقاله برای تست رندر تگ',
                    'slug'      => $articleSlug,
                    'body_html' => '<p>متن تست</p>',
                    'excerpt'   => 'خلاصه',
                ],
            ],
        );

        $bus->dispatch($create);

        $response = $this->get("/fa/articles/{$articleSlug}");

        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertSee($tagLabel);
    }

    #[Test]
    public function it_resolves_tag_route_binding_via_slug_record(): void
    {
        $tagId = (string) Str::uuid();
        $uniqueSlug = 'test-tag-route-' . uniqid();
        $tagName = 'تگ تست روت ' . uniqid();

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

        $tagModel = new Tag();
        $resolved = $tagModel->resolveRouteBinding($uniqueSlug, 'slug');

        $this->assertNotNull($resolved);
        $this->assertEquals($tagId, (string) $resolved->getKey());
        $this->assertEquals($tagName, $resolved->name);
    }

    #[Test]
    public function it_caches_all_tags_for_select_and_invalidates_on_tag_creation(): void
    {
        /** @var \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $provider */
        $provider = app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);

        $initialTags = $provider->getAllTagsForSelect('fa');
        $this->assertIsArray($initialTags);

        // Create new tag via provider
        $newTagName = 'تگ جدید تست کش ' . uniqid();
        $newTagId = $provider->createTag([
            'fa' => ['name' => $newTagName, 'slug' => 'test-cache-slug-' . uniqid()],
        ]);

        $this->assertNotEmpty($newTagId);

        // Query again, cache invalidation must allow the new tag to appear
        $updatedTags = $provider->getAllTagsForSelect('fa');
        $tagNames = array_column($updatedTags, 'name');

        $this->assertContains($newTagName, $tagNames, 'New tag must appear after cache invalidation');
    }

    #[Test]
    public function it_renders_tags_on_article_detail_even_if_secondary_locale_is_missing(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $tagLabel = 'تگ فارسی بدون ترجمه ' . uniqid();
        $articleSlug = 'article-single-locale-tag-' . uniqid();

        $create = new CreateArticleCommand(
            title: 'مقاله تگ تک زبانه',
            body: '<p>متن</p>',
            slug: $articleSlug,
            status: 'published',
            tags: [$tagLabel],
            translations: [
                'fa' => [
                    'title'     => 'مقاله تگ تک زبانه',
                    'slug'      => $articleSlug,
                    'body_html' => '<p>متن</p>',
                    'excerpt'   => 'خلاصه',
                ],
            ],
        );

        $bus->dispatch($create);

        /** @var \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $provider */
        $provider = app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
        $tagsResolvedFa = $provider->getTagsForArticle([$tagLabel], 'fa');
        $this->assertNotEmpty($tagsResolvedFa);
        $this->assertEquals($tagLabel, $tagsResolvedFa[0]['name']);

        // In EN locale, fallback must resolve rather than dropping the tag
        $tagsResolvedEn = $provider->getTagsForArticle([$tagLabel], 'en');
        $this->assertNotEmpty($tagsResolvedEn, 'Attached tags must not be skipped when secondary locale is missing');
        $this->assertEquals($tagLabel, $tagsResolvedEn[0]['name']);
    }

    #[Test]
    public function it_renders_tag_archive_page_with_clickable_article_links_and_full_metadata(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $tagLabel = 'برچسب تست متادیتا ' . uniqid();
        $articleSlug = 'article-tag-metadata-' . uniqid();
        $articleTitle = 'عنوان مقاله تست متادیتا ' . uniqid();

        $create = new CreateArticleCommand(
            title: $articleTitle,
            body: '<p>محتوای کامل مقاله تست برای محاسبه زمان مطالعه</p>',
            slug: $articleSlug,
            status: 'published',
            tags: [$tagLabel],
            readingTime: 4,
            translations: [
                'fa' => [
                    'title'     => $articleTitle,
                    'slug'      => $articleSlug,
                    'body_html' => '<p>محتوای کامل مقاله تست برای محاسبه زمان مطالعه</p>',
                    'excerpt'   => 'خلاصه تست',
                ],
            ],
        );

        $bus->dispatch($create);

        /** @var \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $provider */
        $provider = app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
        $resolvedTags = $provider->getTagsForArticle([$tagLabel], 'fa');
        $this->assertNotEmpty($resolvedTags);
        $tagSlug = $resolvedTags[0]['slug'];

        // Test localized article tag route: /{locale}/articles/tag/{tag}
        $response = $this->get("/fa/articles/tag/{$tagSlug}");
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertSee($articleTitle);
        $response->assertSee('/fa/articles/' . $articleSlug);
        $response->assertSee('news-meta');
        $response->assertSee('news-reading-time');

        // Test root alias route: /{locale}/tag/{tag}
        $aliasResponse = $this->get("/fa/tag/{$tagSlug}");
        $this->assertNotEquals(500, $aliasResponse->getStatusCode());
        $aliasResponse->assertSee($articleTitle);
    }
}
