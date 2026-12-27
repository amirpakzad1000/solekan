<?php

declare(strict_types=1);

namespace Studiobarg\Page\Tests\Standalone;

use Illuminate\Support\Facades\Route;
use Studiobarg\Page\Application\Services\GetPageForFrontBySlugService;
use Studiobarg\Page\Application\Services\PageApplicationService;
use Studiobarg\Page\Infrastructure\Adapters\PageSitemapUrlResolver;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Tests\TestCase;

final class PagePackageTest extends TestCase
{
    public function test_bilingual_pages_faqs_seo_and_cache_without_host(): void
    {
        if (getenv('STUDIOBARG_PAGE_FIXTURE') !== '1' || is_dir(base_path('modules/studiobarg'))) {
            $this->markTestSkipped('Requires the disposable pre-migrated Laravel fixture.');
        }

        app()->setLocale('fa');
        $this->assertFalse(class_exists(\Studiobarg\Front\Infrastructure\Services\ProxyService::class));
        $this->assertFalse(class_exists(\Studiobarg\Form\Application\Handlers\GetFormBySlugHandler::class));
        $this->assertFalse(Route::has('admin.pages.index'));
        $this->assertFalse(Route::has('pages.show'));
        $service = app(PageApplicationService::class);
        $reader = app(GetPageForFrontBySlugService::class);
        $page = $service->createPage('تماس', 'contact-us', '<p>تماس</p>', [
            'fa' => ['title' => 'تماس', 'slug' => 'contact-us', 'body_html' => '<p>متن فارسی</p>'],
            'en' => ['title' => 'Contact', 'slug' => 'contact-en', 'body_html' => '<p>English content</p>'],
        ], [
            'seo_data' => ['fa' => ['context' => 'page', 'meta_title' => 'Contact SEO']],
            'faqs' => ['fa' => [['question' => 'پرسش', 'answer' => 'پاسخ']]],
        ]);
        $model = EloquentPage::findOrFail($page->getId());
        $this->assertSame('contact-en', $model->getSlugForLocale('en'));
        $this->assertSame('تماس', $reader('contact-us', 'fa')->title);
        $this->assertSame('پرسش', $reader('contact-us', 'fa')->faqs[0]['question']);
        $this->assertDatabaseHas('seo_meta', ['model_id' => $model->id, 'context' => 'page']);
        $this->assertSame('contact-en', app(PageSitemapUrlResolver::class)->batchResolveSlugs([$model->id], 'en')[$model->id]);
        $this->assertSame([], app(PageSitemapUrlResolver::class)->batchResolveSlugs(['missing'], 'en'));

        app()->setLocale('en');
        $this->assertSame('Contact', $reader('contact-en', 'en')->title);
        $service->updatePage($model->id, 'Contact updated', 'contact-en', null, [
            'en' => ['title' => 'Updated English', 'body_html' => '<p>Updated</p>'],
        ]);
        $this->assertSame('Updated English', $reader('contact-en', 'en')->title);
        $this->assertTrue($service->deletePage($model->id));
        $this->assertNull($reader('contact-en', 'en'));
    }
}
