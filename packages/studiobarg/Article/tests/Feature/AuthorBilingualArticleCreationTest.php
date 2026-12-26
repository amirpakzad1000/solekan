<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

final class AuthorBilingualArticleCreationTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthor(): User
    {
        $this->seed(RolePermissionTableSeeder::class);

        $author = User::factory()->create();
        $author->assignRole('author');

        return $author;
    }

    #[Test]
    public function author_can_create_edit_and_update_bilingual_article_with_excerpts_and_editorjs_content(): void
    {
        $author = $this->createAuthor();
        $unique = uniqid();

        $faTitle   = 'مقاله دوزبانه نویسنده ' . $unique;
        $faSlug    = 'fa-author-bilingual-' . $unique;
        $faExcerpt = 'خلاصه فارسی مقاله تستی برای بررسی ذخیره کامل ' . $unique;
        $faHtml    = '<h2>تیتر فارسی</h2><p>محتوای پاراگراف فارسی</p>';
        $faDelta   = [
            'time'    => 1730000000000,
            'version' => '2.31.0',
            'blocks'  => [
                [
                    'type' => 'header',
                    'data' => ['text' => 'تیتر فارسی', 'level' => 2],
                ],
                [
                    'type' => 'paragraph',
                    'data' => ['text' => 'محتوای پاراگراف فارسی'],
                ],
                [
                    'type' => 'list',
                    'data' => ['style' => 'unordered', 'items' => ['مورد اول', 'مورد دوم']],
                ],
                [
                    'type' => 'quote',
                    'data' => ['text' => 'نقل قول تستی', 'caption' => 'نویسنده', 'alignment' => 'right'],
                ],
                [
                    'type' => 'delimiter',
                    'data' => [],
                ],
                [
                    'type' => 'table',
                    'data' => ['withHeadings' => true, 'content' => [['ستون ۱', 'ستون ۲'], ['مقدار ۱', 'مقدار ۲']]],
                ],
                [
                    'type' => 'image',
                    'data' => [
                        'file'    => ['url' => 'https://example.com/test.webp'],
                        'caption' => 'توضیح تصویر',
                    ],
                ],
                [
                    'type' => 'twoCol',
                    'data' => ['left' => '<p>متن چپ</p>', 'right' => '<p>متن راست</p>'],
                ],
                [
                    'type' => 'gallery',
                    'data' => [
                        'columns' => 2,
                        'images'  => [['url' => 'https://example.com/g1.webp', 'caption' => 'اول']],
                    ],
                ],
            ],
        ];

        $enTitle   = 'English Author Bilingual Article ' . $unique;
        $enSlug    = 'en-author-bilingual-' . $unique;
        $enExcerpt = 'English summary excerpt saved cleanly ' . $unique;
        $enHtml    = '<h2>English Heading</h2><p>English body paragraph content.</p>';
        $enDelta   = [
            'time'    => 1730000000001,
            'version' => '2.31.0',
            'blocks'  => [
                [
                    'type' => 'header',
                    'data' => ['text' => 'English Heading', 'level' => 2],
                ],
                [
                    'type' => 'paragraph',
                    'data' => ['text' => 'English body paragraph content.'],
                ],
                [
                    'type' => 'quote',
                    'data' => ['text' => 'English quote text', 'caption' => 'Author', 'alignment' => 'left'],
                ],
            ],
        ];

        $storeResponse = $this->actingAs($author, 'web')->post(route('admin.articles.store'), [
            'title'         => $faTitle,
            'slug'          => $faSlug,
            'excerpt'       => $faExcerpt,
            'body'          => $faHtml,
            'body_delta'    => json_encode($faDelta, JSON_UNESCAPED_UNICODE),
            'title_en'      => $enTitle,
            'slug_en'       => $enSlug,
            'excerpt_en'    => $enExcerpt,
            'body_html_en'  => $enHtml,
            'body_delta_en' => json_encode($enDelta, JSON_UNESCAPED_UNICODE),
            'status'        => 'draft',
        ]);

        $storeResponse->assertSessionHasNoErrors();
        $storeResponse->assertStatus(302);

        $article = ArticleModel::where('author_id', (string) $author->id)->latest('created_at')->first();
        $this->assertNotNull($article);

        $faTranslation = ArticleTranslationModel::where('article_id', (string) $article->id)
            ->where('locale', 'fa')
            ->first();
        $this->assertNotNull($faTranslation, 'Persian translation row should be persisted');
        $this->assertSame($faTitle, $faTranslation->title);
        $this->assertSame($faExcerpt, $faTranslation->excerpt);
        $this->assertSame($faHtml, $faTranslation->body_html);
        $this->assertIsArray($faTranslation->body_delta);
        $this->assertCount(9, $faTranslation->body_delta['blocks'] ?? []);
        $this->assertSame('تیتر فارسی', $faTranslation->body_delta['blocks'][0]['data']['text'] ?? null);
        $this->assertSame('محتوای پاراگراف فارسی', $faTranslation->body_delta['blocks'][1]['data']['text'] ?? null);

        $enTranslation = ArticleTranslationModel::where('article_id', (string) $article->id)
            ->where('locale', 'en')
            ->first();
        $this->assertNotNull($enTranslation, 'English translation row should be persisted');
        $this->assertSame($enTitle, $enTranslation->title);
        $this->assertSame($enExcerpt, $enTranslation->excerpt);
        $this->assertSame($enHtml, $enTranslation->body_html);
        $this->assertIsArray($enTranslation->body_delta);
        $this->assertCount(3, $enTranslation->body_delta['blocks'] ?? []);
        $this->assertSame('English Heading', $enTranslation->body_delta['blocks'][0]['data']['text'] ?? null);
        $this->assertSame('English body paragraph content.', $enTranslation->body_delta['blocks'][1]['data']['text'] ?? null);

        $editResponse = $this->withoutVite()
            ->actingAs($author, 'web')
            ->get(route('admin.articles.edit', $article->id));

        $editResponse->assertStatus(200);
        $editResponse->assertSee($faTitle);
        $editResponse->assertSee($faExcerpt);
        $editResponse->assertSee($enTitle);
        $editResponse->assertSee($enExcerpt);
        $editResponse->assertSee('id="article-body-delta"', false);
        $editResponse->assertSee('id="article-body-delta-en"', false);
        $editResponse->assertSee('محتوای پاراگراف فارسی', false);
        $editResponse->assertSee('English body paragraph content.', false);

        // Verify author can also update both FA and EN excerpts and Editor.js deltas
        $updatedFaExcerpt = 'خلاصه ویرایش شده فارسی ' . $unique;
        $updatedEnExcerpt = 'Updated English excerpt ' . $unique;
        $updatedEnDelta   = [
            'time'    => 1730000000999,
            'version' => '2.31.0',
            'blocks'  => [
                ['type' => 'paragraph', 'data' => ['text' => 'Updated English EditorJS paragraph.']],
            ],
        ];

        $updateResponse = $this->actingAs($author, 'web')->put(route('admin.articles.update', $article->id), [
            'title'         => $faTitle,
            'slug'          => $faSlug,
            'excerpt'       => $updatedFaExcerpt,
            'body'          => '<p>پاراگراف ویرایش شده</p>',
            'body_delta'    => json_encode([
                'time'    => 1730000000888,
                'version' => '2.31.0',
                'blocks'  => [['type' => 'paragraph', 'data' => ['text' => 'پاراگراف ویرایش شده']]],
            ], JSON_UNESCAPED_UNICODE),
            'title_en'      => $enTitle,
            'slug_en'       => $enSlug,
            'excerpt_en'    => $updatedEnExcerpt,
            'body_html_en'  => '<p>Updated English EditorJS paragraph.</p>',
            'body_delta_en' => json_encode($updatedEnDelta, JSON_UNESCAPED_UNICODE),
            'status'        => 'draft',
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $updateResponse->assertStatus(302);

        $faTranslation->refresh();
        $enTranslation->refresh();

        $this->assertSame($updatedFaExcerpt, $faTranslation->excerpt);
        $this->assertSame('پاراگراف ویرایش شده', $faTranslation->body_delta['blocks'][0]['data']['text'] ?? null);
        $this->assertSame($updatedEnExcerpt, $enTranslation->excerpt);
        $this->assertIsArray($enTranslation->body_delta);
        $this->assertSame('Updated English EditorJS paragraph.', $enTranslation->body_delta['blocks'][0]['data']['text'] ?? null);
    }

    #[Test]
    public function persian_only_article_creation_skips_empty_english_translation_row(): void
    {
        $author = $this->createAuthor();
        $unique = uniqid();

        $response = $this->actingAs($author, 'web')->post(route('admin.articles.store'), [
            'title'         => 'فقط فارسی ' . $unique,
            'slug'          => 'fa-only-' . $unique,
            'excerpt'       => 'خلاصه فقط فارسی',
            'body'          => '<p>متن فارسی</p>',
            'body_delta'    => json_encode([
                'time'    => 1730000000000,
                'version' => '2.31.0',
                'blocks'  => [['type' => 'paragraph', 'data' => ['text' => 'متن فارسی']]],
            ], JSON_UNESCAPED_UNICODE),
            'title_en'      => '',
            'excerpt_en'    => '',
            'body_html_en'  => '',
            'body_delta_en' => json_encode(['time' => 1730000000000, 'blocks' => [], 'version' => '2.31.0']),
            'status'        => 'draft',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertStatus(302);

        $article = ArticleModel::where('author_id', (string) $author->id)->latest('created_at')->first();
        $this->assertNotNull($article);

        $this->assertNotNull(
            ArticleTranslationModel::where('article_id', (string) $article->id)->where('locale', 'fa')->first()
        );
        $this->assertNull(
            ArticleTranslationModel::where('article_id', (string) $article->id)->where('locale', 'en')->first()
        );
    }
}
