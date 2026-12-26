<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Commands\UpdateArticleCommand;
use Studiobarg\Article\Application\Handlers\CreateArticleHandler;
use Studiobarg\Article\Application\Handlers\UpdateArticleHandler;
use Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Tests\TestCase;

final class AdminArticleSeoAndBilingualTagsTest extends TestCase
{
    #[Test]
    public function it_persists_seo_metadata_for_both_fa_and_en_when_creating_and_updating_article(): void
    {
        $unique = uniqid();
        $slug = 'seo-article-' . $unique;

        $seoDataCreate = [
            'fa' => [
                'meta_title'       => 'عنوان سئو تستی ' . $unique,
                'meta_description' => 'توضیحات سئو تستی ' . $unique,
                'robots'           => 'index,follow',
                'canonical'        => 'https://example.com/fa/articles/' . $slug,
            ],
            'en' => [
                'meta_title'       => 'Test English SEO ' . $unique,
                'meta_description' => 'Test English SEO Description ' . $unique,
                'robots'           => 'noindex,follow',
                'canonical'        => 'https://example.com/en/articles/' . $slug,
            ],
        ];

        $createCommand = new CreateArticleCommand(
            title: 'مقاله تستی سئو ' . $unique,
            body: '<p>متن تست سئو</p>',
            slug: $slug,
            status: 'published',
            translations: [
                'fa' => ['title' => 'مقاله تستی سئو ' . $unique, 'slug' => $slug, 'body_html' => '<p>متن</p>'],
                'en' => ['title' => 'Test SEO Article ' . $unique, 'slug' => 'en-' . $slug, 'body_html' => '<p>Content</p>'],
            ],
            seoData: $seoDataCreate,
        );

        /** @var CreateArticleHandler $createHandler */
        $createHandler = app(CreateArticleHandler::class);
        $articleDto = $createHandler->handle($createCommand);

        $articleId = (string) $articleDto->id;
        $this->assertNotEmpty($articleId);

        // Verify seo_meta records if table exists
        if (Schema::hasTable('seo_meta')) {
            $faMeta = DB::table('seo_meta')
                ->where('model_id', $articleId)
                ->where('locale', 'fa')
                ->first();

            $this->assertNotNull($faMeta, 'Persian SEO meta record should be persisted');
            $this->assertSame('عنوان سئو تستی ' . $unique, $faMeta->meta_title);
            $this->assertSame('index,follow', $faMeta->robots);

            $enMeta = DB::table('seo_meta')
                ->where('model_id', $articleId)
                ->where('locale', 'en')
                ->first();

            $this->assertNotNull($enMeta, 'English SEO meta record should be persisted');
            $this->assertSame('Test English SEO ' . $unique, $enMeta->meta_title);
            $this->assertSame('noindex,follow', $enMeta->robots);
        }

        // Verify ArticleModel hydration methods
        $articleModel = ArticleModel::find($articleId);
        $this->assertNotNull($articleModel);
        $articleModel->load(['translations', 'seoMetas']);

        $hydratedFa = $articleModel->seoMetaForLocale('fa');
        $this->assertNotNull($hydratedFa);
        $this->assertSame('عنوان سئو تستی ' . $unique, $hydratedFa->meta_title);

        $hydratedEn = $articleModel->seoMetaForLocale('en');
        $this->assertNotNull($hydratedEn);
        $this->assertSame('Test English SEO ' . $unique, $hydratedEn->meta_title);

        // Verify getSeoMetaAttribute() respects fallback locale
        config(['app.fallback_locale' => 'fa']);
        $this->assertSame('عنوان سئو تستی ' . $unique, $articleModel->seoMeta?->meta_title);

        // Test Update with updated SEO
        $seoDataUpdate = [
            'fa' => [
                'meta_title'       => 'عنوان ویرایش شده ' . $unique,
                'meta_description' => 'توضیحات ویرایش شده ' . $unique,
                'robots'           => 'noindex,nofollow',
            ],
            'en' => [
                'meta_title'       => 'Updated English SEO ' . $unique,
                'meta_description' => 'Updated English Description ' . $unique,
                'robots'           => 'index,nofollow',
            ],
        ];

        $updateCommand = new UpdateArticleCommand(
            id: $articleId,
            title: 'مقاله ویرایش شده',
            translations: [
                'fa' => ['title' => 'مقاله ویرایش شده ' . $unique, 'slug' => $slug, 'body_html' => '<p>متن جدید</p>'],
                'en' => ['title' => 'Updated Article ' . $unique, 'slug' => 'en-' . $slug, 'body_html' => '<p>New Content</p>'],
            ],
            seoData: $seoDataUpdate,
        );

        /** @var UpdateArticleHandler $updateHandler */
        $updateHandler = app(UpdateArticleHandler::class);
        $updateHandler->handle($updateCommand);

        if (Schema::hasTable('seo_meta')) {
            $updatedFa = DB::table('seo_meta')
                ->where('model_id', $articleId)
                ->where('locale', 'fa')
                ->first();

            $this->assertNotNull($updatedFa);
            $this->assertSame('عنوان ویرایش شده ' . $unique, $updatedFa->meta_title);
            $this->assertSame('noindex,nofollow', $updatedFa->robots);

            $updatedEn = DB::table('seo_meta')
                ->where('model_id', $articleId)
                ->where('locale', 'en')
                ->first();

            $this->assertNotNull($updatedEn);
            $this->assertSame('Updated English SEO ' . $unique, $updatedEn->meta_title);
            $this->assertSame('index,nofollow', $updatedEn->robots);
        }
    }

    #[Test]
    public function it_persists_bilingual_tags_and_syncs_both_to_article_without_cross_locale_leakage(): void
    {
        $unique = uniqid();
        $faTagName = 'تگ فارسی ' . $unique;
        $enTagName = 'English Tag ' . $unique;
        $slug = 'bilingual-tags-article-' . $unique;

        $createCommand = new CreateArticleCommand(
            title: 'مقاله تست تگ‌های دوزبانه ' . $unique,
            body: '<p>متن مقاله</p>',
            slug: $slug,
            status: 'published',
            tags: [$faTagName],
            tagsEn: [$enTagName],
            translations: [
                'fa' => ['title' => 'مقاله تست تگ‌های دوزبانه ' . $unique, 'slug' => $slug, 'body_html' => '<p>متن</p>'],
                'en' => ['title' => 'Bilingual Tags Test ' . $unique, 'slug' => 'en-' . $slug, 'body_html' => '<p>Content</p>'],
            ],
        );

        /** @var CreateArticleHandler $createHandler */
        $createHandler = app(CreateArticleHandler::class);
        $articleDto = $createHandler->handle($createCommand);

        $articleId = (string) $articleDto->id;
        $articleModel = ArticleModel::find($articleId);
        $this->assertNotNull($articleModel);

        $attachedTagIds = $articleModel->tags()->pluck('tags.id')->all();
        $this->assertCount(2, $attachedTagIds, 'Article should have both FA and EN tags attached');

        /** @var ArticleTagProviderInterface $tagProvider */
        $tagProvider = app(ArticleTagProviderInterface::class);

        // Verify with onlyWithTranslation = true:
        // FA should only return tags with FA translation
        $selectedFa = $tagProvider->getSelectedTagsForArticle($attachedTagIds, 'fa', onlyWithTranslation: true);
        $faNames = array_column($selectedFa, 'name');
        $this->assertContains($faTagName, $faNames, 'Persian tag should be in FA selected tags');
        $this->assertNotContains($enTagName, $faNames, 'English tag must NOT leak into FA selected tags');

        // EN should only return tags with EN translation
        $selectedEn = $tagProvider->getSelectedTagsForArticle($attachedTagIds, 'en', onlyWithTranslation: true);
        $enNames = array_column($selectedEn, 'name');
        $this->assertContains($enTagName, $enNames, 'English tag should be in EN selected tags');
        $this->assertNotContains($faTagName, $enNames, 'Persian tag must NOT leak into EN selected tags');

        // Verify slugs were created for respective locales in central slugs table
        if (Schema::hasTable('slugs')) {
            $faTagId = array_column($selectedFa, 'id')[0] ?? null;
            $this->assertNotNull($faTagId);
            $faSlug = DB::table('slugs')
                ->where('model_id', $faTagId)
                ->where('locale', 'fa')
                ->first();
            $this->assertNotNull($faSlug, 'Persian slug must exist for Persian tag');

            $enTagId = array_column($selectedEn, 'id')[0] ?? null;
            $this->assertNotNull($enTagId);
            $enSlug = DB::table('slugs')
                ->where('model_id', $enTagId)
                ->where('locale', 'en')
                ->first();
            $this->assertNotNull($enSlug, 'English slug must exist for English tag');
        }
    }
}
