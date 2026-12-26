<?php

declare(strict_types=1);

namespace Studiobarg\Article\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\Article\Application\Services\ArticleApplicationService;
use Studiobarg\Article\Domain\Interfaces\ArticleFaqProvider;
use Studiobarg\Article\Infrastructure\Models\ArticleLiveEditModel;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\Article\Infrastructure\Services\ArticleInternalLinkAudit;
use Studiobarg\Article\Presentation\Support\ArticleEditorRecovery;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class ArticleEditorialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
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

    public function test_technical_crawler_does_not_dispatch_article_view_counter(): void
    {
        $article = $this->article($this->user());
        $url = route('articles.show', ['locale' => 'fa', 'article' => $article->getSlugForLocale('fa', false)]);
        \Illuminate\Support\Facades\Bus::fake([\Studiobarg\Article\Infrastructure\Jobs\IncrementArticleViewsJob::class]);
        $this->withHeader('User-Agent', 'StudioBargSeoAudit/1.0')->get($url)->assertOk();
        \Illuminate\Support\Facades\Bus::assertNotDispatched(\Studiobarg\Article\Infrastructure\Jobs\IncrementArticleViewsJob::class);
        $this->withHeader('User-Agent', 'Normal visitor')->get($url)->assertOk();
        \Illuminate\Support\Facades\Bus::assertDispatched(\Studiobarg\Article\Infrastructure\Jobs\IncrementArticleViewsJob::class);
    }

    public function test_faqs_are_ordered_localized_and_visible_only_through_the_saved_article(): void
    {
        $author = $this->user();
        $other = $this->user();
        $article = $this->article($author, false);
        $url = route('admin.articles.editorial.faqs.save', [$article->id, 'fa']);
        $this->actingAs($other)->put($url, ['faqs' => [['question' => 'Forbidden question', 'answer' => 'Forbidden answer']]])->assertForbidden();
        $this->actingAs($author)->put($url, ['faqs' => [['question' => 'Incomplete']]])->assertSessionHasErrors();
        $this->put($url, ['faqs' => [
            ['question' => 'Question two', 'answer' => 'Second response'],
            ['question' => 'Question one', 'answer' => 'First response'],
        ]])->assertRedirect();
        $this->put(route('admin.articles.editorial.faqs.save', [$article->id, 'en']), [
            'faqs' => [['question' => 'English question', 'answer' => 'English response']],
        ])->assertRedirect();

        $provider = app(ArticleFaqProvider::class);
        $this->assertSame(['Question two', 'Question one'], array_column($provider->getFaqs($article->id, 'fa'), 'question'));
        $this->assertSame(['English question'], array_column($provider->getFaqs($article->id, 'en'), 'question'));

        DB::table('articles')->where('id', $article->id)->update(['status' => 'published', 'published_at' => now()->subDay()]);
        $article->refresh();
        $this->put($url, ['faqs' => []])->assertSessionHasErrors('faqs');
        $this->assertCount(2, $provider->getFaqs($article->id, 'fa'));
        $state = app(ArticleSeoStateQuery::class)->forArticle($article, true)['fa'];
        $faqGraph = collect($state->schema['@graph'])->firstWhere('@type', 'FAQPage');
        $this->assertSame(['Question two', 'Question one'], array_column($faqGraph['mainEntity'], 'name'));
        $this->get(route('articles.show', ['locale' => 'fa', 'article' => $article->getSlugForLocale('fa', false)]))
            ->assertOk()->assertSee('Question two')->assertSee('Second response')->assertDontSee('English question');
        $this->getJson(route('api.articles.show', ['slug' => $article->getSlugForLocale('fa', false)]))
            ->assertOk()->assertJsonPath('data.faqs.0.question', 'Question two');
    }

    public function test_staged_content_and_faqs_are_private_until_manager_approval(): void
    {
        $author = $this->user();
        $manager = $this->user(true);
        $other = $this->user();
        $article = $this->article($author);
        $slug = $article->getSlugForLocale('fa', false);
        $date = $article->published_at->toAtomString();
        $route = route('admin.articles.editorial.live', [$article->id, 'fa']);
        $this->actingAs($other)->get($route)->assertForbidden();
        $hash = $this->actingAs($author)->get($route)->assertOk()->viewData('sourceHash');
        $this->put(route('admin.articles.editorial.live.save', [$article->id, 'fa']), [
            'version' => 0, 'source_hash' => $hash, 'title' => 'Proposed title', 'excerpt' => 'New excerpt',
            'body' => '<p>Proposed text</p>',
            'body_delta' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Proposed text']]]]),
            'faqs' => [['question' => 'Proposed FAQ', 'answer' => 'Proposed answer']],
            'editor_recovery_token' => str_repeat('b', 32),
        ])->assertRedirect()->assertSessionHas('article_editor_receipt', [
            'key' => ArticleEditorRecovery::key((string) $author->id, 'live:' . $article->id . ':fa'),
            'token' => str_repeat('b', 32),
        ]);

        $edit = ArticleLiveEditModel::query()->where('article_id', $article->id)->firstOrFail();
        $this->assertSame('draft', $edit->status);
        $this->assertSame('Original fa', $article->fresh()->translationForLocale('fa')->title);
        $this->assertSame([], app(ArticleFaqProvider::class)->getFaqs($article->id, 'fa'));
        $public = app(ArticleApplicationService::class)->getArticleBySlug($slug, true, 'fa');
        $this->assertSame('Original fa', $public->article->title);

        $url = route('admin.articles.editorial.live.transition', [$article->id, 'fa']);
        $this->patch($url, ['edit_id' => $edit->id, 'version' => $edit->version, 'action' => 'submit'])->assertRedirect();
        $edit->refresh();
        $this->assertSame('pending', $edit->status);
        $this->patch($url, ['edit_id' => $edit->id, 'version' => $edit->version, 'action' => 'approve'])->assertForbidden();
        $this->actingAs($manager)->get(route('admin.articles.workflow.index', ['live_review' => 1]))
            ->assertOk()->assertViewHas('articles', fn ($list) => $list->getCollection()->pluck('id')->all() === [$article->id]);
        $this->patch($url, ['edit_id' => $edit->id, 'version' => $edit->version, 'action' => 'approve'])->assertRedirect();
        $this->assertDatabaseMissing('article_live_edits', ['id' => $edit->id]);
        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertSame($slug, $article->getSlugForLocale('fa', false));
        $this->assertSame($date, $article->published_at->toAtomString());
        $this->assertSame('ready', $article->translationForLocale('fa')->translation_status);
        $this->assertSame('Proposed title', $article->translationForLocale('fa')->title);
        $this->assertSame('Original en', $article->translationForLocale('en')->title);
        $this->assertSame(['Proposed FAQ'], array_column(app(ArticleFaqProvider::class)->getFaqs($article->id, 'fa'), 'question'));
        $this->assertGreaterThanOrEqual(2, $article->revisions()->where('locale', 'fa')->count());
        $this->assertSame('Proposed title', app(ArticleApplicationService::class)->getArticleBySlug($slug, true, 'fa')->article->title);
    }

    public function test_stale_forms_and_conflicting_public_edits_cannot_overwrite_current_content(): void
    {
        $author = $this->user();
        $manager = $this->user(true);
        $article = $this->article($author);
        $locale = 'fa';
        $this->actingAs($author);
        $hash = $this->get(route('admin.articles.editorial.live', [$article->id, $locale]))->assertOk()->viewData('sourceHash');
        $save = route('admin.articles.editorial.live.save', [$article->id, $locale]);
        $data = ['version' => 0, 'source_hash' => $hash, 'title' => 'Proposed title', 'body' => '<p>Proposed text</p>'];
        $this->put($save, $data)->assertRedirect();
        $this->put($save, $data)->assertSessionHasErrors('live_edit');
        $edit = ArticleLiveEditModel::query()->where('article_id', $article->id)->firstOrFail();
        $transition = route('admin.articles.editorial.live.transition', [$article->id, $locale]);
        $this->patch($transition, ['edit_id' => $edit->id, 'version' => $edit->version, 'action' => 'submit'])->assertRedirect();
        $edit->refresh();
        DB::table('article_translations')->where('article_id', $article->id)->where('locale', $locale)
            ->update(['title' => 'Independent published change']);
        $this->actingAs($manager)->patch($transition, ['edit_id' => $edit->id, 'version' => $edit->version, 'action' => 'approve'])
            ->assertSessionHasErrors('live_edit');
        $this->assertSame('Independent published change', $article->fresh()->translationForLocale('fa')->title);
        $this->assertSame('pending', $edit->fresh()->status);
    }

    public function test_main_article_form_creates_and_updates_localized_faqs(): void
    {
        $author = $this->user();
        $this->actingAs($author)->get(route('admin.articles.create'))->assertOk()
            ->assertSee('name="faq_present[fa]"', false)
            ->assertSee('name="faq_present[en]"', false)
            ->assertSee('id="article-en-translation"', false)
            ->assertSee('id="article-body-editor"', false)
            ->assertSee('id="article-body-en-editor"', false);

        $content = [
            'title' => 'Article FAQ form',
            'body' => '<p>Article content for testing.</p>',
            'title_en' => 'English article FAQ form',
            'body_html_en' => '<p>English article content.</p>',
            'priority' => 12,
            'translations' => [
                'fa' => ['slug' => 'faq-form-fa'],
                'en' => ['slug' => 'faq-form-en'],
            ],
        ];
        $this->post(route('admin.articles.store'), $content + [
            'status' => 'draft',
            'faq_present' => ['fa' => '1', 'en' => '1'],
            'faqs' => [
                'fa' => [
                    ['question' => 'First fa question', 'answer' => 'First answer'],
                    ['question' => 'Second fa question', 'answer' => 'Second answer'],
                    ['question' => '', 'answer' => ''],
                ],
                'en' => [['question' => 'English FAQ', 'answer' => 'English answer']],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $article = ArticleModel::query()->where('author_id', $author->id)->firstOrFail();
        $provider = app(ArticleFaqProvider::class);
        $this->assertSame(12, (int) $article->priority);
        $this->assertSame(['First fa question', 'Second fa question'], array_column($provider->getFaqs($article->id, 'fa'), 'question'));
        $this->assertSame(['English FAQ'], array_column($provider->getFaqs($article->id, 'en'), 'question'));
        $this->get(route('admin.articles.edit', $article->id))->assertOk()
            ->assertSee('name="faqs[fa][0][question]"', false)
            ->assertSee('name="faqs[en][0][question]"', false)
            ->assertSee('English FAQ');

        $url = route('admin.articles.update', $article->id);
        $this->put($url, array_replace($content, [
            'priority' => 7,
            'faq_present' => ['fa' => '1'],
            'faqs' => ['fa' => [['question' => 'Updated FAQ', 'answer' => 'Updated answer']]],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.articles.show', $article->id));
        $this->assertSame(7, (int) $article->fresh()->priority);
        $this->assertSame(['Updated FAQ'], array_column($provider->getFaqs($article->id, 'fa'), 'question'));
        $this->assertSame(['English FAQ'], array_column($provider->getFaqs($article->id, 'en'), 'question'));

        // Omitting FAQ fields preserves both locales (legacy callers).
        $this->put($url, $content)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(1, $provider->getFaqs($article->id, 'fa'));

        // A submitted locale marker without rows explicitly removes that locale's FAQs.
        $this->put($url, $content + ['faq_present' => ['fa' => '1']])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([], $provider->getFaqs($article->id, 'fa'));
        $this->assertCount(1, $provider->getFaqs($article->id, 'en'));
        $this->assertSame('draft', $article->fresh()->status);

        $this->actingAs($this->user())->put($url, $content + ['faq_present' => ['en' => '1']])->assertForbidden();
        $this->assertCount(1, $provider->getFaqs($article->id, 'en'));
    }

    public function test_main_article_form_rejects_invalid_faqs_without_partial_writes(): void
    {
        $author = $this->user();
        $this->actingAs($author);
        $content = ['title' => 'FAQ validation', 'body' => '<p>Content</p>', 'status' => 'draft'];
        $this->post(route('admin.articles.store'), $content + [
            'faqs' => ['fa' => [['question' => 'Incomplete']]],
        ])->assertSessionHasErrors('faqs.fa.0');
        $this->post(route('admin.articles.store'), $content + [
            'faqs' => ['en' => [['question' => 'Question', 'answer' => 'Answer']]],
        ])->assertSessionHasErrors('title_en');
        $this->post(route('admin.articles.store'), $content + [
            'faqs' => ['fa' => array_fill(0, 21, ['question' => 'Question', 'answer' => 'Answer'])],
        ])->assertSessionHasErrors('faqs.fa');
        $this->assertFalse(ArticleModel::query()->where('author_id', $author->id)->exists());

        $article = $this->article($author, false);
        $this->put(route('admin.articles.update', $article->id), [
            'title' => 'Should not be saved',
            'body' => '<p>Changed content</p>',
            'faqs' => ['fa' => [['question' => 'Incomplete']]],
        ])->assertSessionHasErrors('faqs.fa.0');
        $this->assertSame('Original fa', $article->fresh()->translationForLocale('fa')->title);
    }

    public function test_published_direct_faq_edit_remains_manager_only(): void
    {
        $author = $this->user();
        $article = $this->article($author);
        $url = route('admin.articles.update', $article->id);
        $data = [
            'title' => 'Original fa',
            'body' => '<p>Original article text.</p>',
            'faqs' => ['fa' => [['question' => 'Public FAQ', 'answer' => 'Public answer']]],
        ];

        $this->actingAs($author)->put($url, $data)->assertForbidden();
        $this->actingAs($this->user(true))->put($url, $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.articles.show', $article->id));
        $this->assertSame('published', $article->fresh()->status);
        $this->assertSame(['Public FAQ'], array_column(app(ArticleFaqProvider::class)->getFaqs($article->id, 'fa'), 'question'));
    }

    public function test_recovery_receipt_is_scoped_and_only_issued_after_successful_save(): void
    {
        $author = $this->user();
        $other = $this->user();
        $article = $this->article($author, false);
        $scope = 'edit:' . $article->id;
        $key = ArticleEditorRecovery::key((string) $author->id, $scope);
        $token = str_repeat('a', 32);
        $this->assertNotSame($key, ArticleEditorRecovery::key((string) $other->id, $scope));
        $this->assertNotSame($key, ArticleEditorRecovery::key((string) $author->id, 'create'));
        $this->assertNotSame($key, ArticleEditorRecovery::key((string) $author->id, 'live:' . $article->id . ':fa'));

        $this->actingAs($author)->get(route('admin.articles.edit', $article->id))
            ->assertOk()->assertSee($key)->assertSee('data-article-quality="fa"', false);
        $url = route('admin.articles.update', $article->id);
        $this->put($url, ['title' => '', 'editor_recovery_token' => $token])
            ->assertSessionHasErrors('title')->assertSessionMissing('article_editor_receipt');
        $this->put($url, [
            'title' => 'Recovered article',
            'body' => '<p>Recovered text</p>',
            'editor_recovery_token' => $token,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.articles.show', $article->id))
            ->assertSessionHas('article_editor_receipt', ['key' => $key, 'token' => $token]);
        $this->get(route('admin.articles.show', $article->id))->assertOk()->assertSee($token);
        $this->assertSame('Recovered article', $article->fresh()->translationForLocale('fa')->title);

        $this->put($url, [
            'title' => 'Recovered article', 'body' => '<p>Recovered text</p>',
            'editor_recovery_token' => ['bad' => 'token'],
        ])->assertSessionHasNoErrors()->assertRedirect()->assertSessionMissing('article_editor_receipt');
    }

    public function test_saved_internal_article_links_are_checked_without_network_requests(): void
    {
        $author = $this->user();
        $published = $this->article($author);
        $draft = $this->article($author, false);
        $path = static fn (string $id): string => (string) parse_url(
            route('articles.show', ['locale' => 'fa', 'article' => $id], false), PHP_URL_PATH
        );
        $publicPath = $path((string) $published->id);
        $draftPath = $path((string) $draft->id);
        $unknownPath = $path((string) Str::uuid());
        $report = app(ArticleInternalLinkAudit::class)->inspect([$publicPath, $draftPath, $unknownPath, '/contact']);
        $this->assertSame(['public', 'not_public', 'unresolved', 'unchecked'], array_column($report, 'state'));
        $this->assertSame([$publicPath, $draftPath, $unknownPath, '/contact'], array_column($report, 'path'));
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

    private function article(UserModel $author, bool $published = true): ArticleModel
    {
        $id = (string) Str::uuid();
        DB::table('articles')->insert([
            'id' => $id, 'author_id' => $author->id,
            'status' => $published ? 'published' : 'draft',
            'published_at' => $published ? now()->subDay() : null,
            'created_at' => now()->subDay(), 'updated_at' => now()->subDay(),
        ]);
        foreach (['fa', 'en'] as $locale) {
            DB::table('article_translations')->insert([
                'id' => (string) Str::uuid(), 'article_id' => $id, 'locale' => $locale,
                'title' => 'Original ' . $locale, 'body_html' => '<p>Original article text.</p>',
                'translation_status' => 'ready', 'translation_provider' => 'manual',
                'created_at' => now()->subDay(), 'updated_at' => now()->subDay(),
            ]);
            DB::table('slugs')->insert([
                'id' => (string) Str::uuid(), 'model_type' => 'article', 'model_id' => $id,
                'locale' => $locale, 'slug' => 'editorial-' . $id . '-' . $locale,
                'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        return ArticleModel::findOrFail($id);
    }
}
