<?php

declare(strict_types=1);

namespace Studiobarg\Page\Presentation\Http\Controllers\Front;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Studiobarg\Form\Application\Handlers\GetFormBySlugHandler;
use Studiobarg\Form\Application\Queries\GetFormBySlugQuery;
use Studiobarg\Form\Domain\Ports\FormSubmissionContextResolverInterface;
use Studiobarg\Front\Application\Contracts\TeamQueryPortInterface;
use Studiobarg\Service\Infrastructure\Queries\PublicServiceCardsQuery;
use Studiobarg\Page\Application\Services\GetPageForFrontBySlugService;
use Studiobarg\Seo\Presentation\Support\HreflangForListPages;
use Studiobarg\Seo\Presentation\Support\SeoMetaFactory;

class PageController extends Controller
{
    public function __construct(
        private GetPageForFrontBySlugService $getPageForFront,
        private SeoMetaFactory $seoMetaFactory,
    ) {
    }

    /**
     * Display a page on the frontend by slug.
     */
    public function show(string $slug)
    {
        $staticExtensions = ['js', 'map', 'css', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'json', 'xml', 'pdf', 'zip', 'rar'];
        $staticPaths = ['vendors', 'src', 'front', 'public', 'assets', 'images', 'fonts', 'css', 'js'];

        $extension = pathinfo($slug, PATHINFO_EXTENSION);
        if (in_array(strtolower($extension), $staticExtensions)) {
            abort(404);
        }

        foreach ($staticPaths as $path) {
            if (str_starts_with($slug, $path . '/') || $slug === $path) {
                abort(404);
            }
        }

        $locale = app()->getLocale() ?: config('locale.default', 'fa');
        $pageVm = ($this->getPageForFront)($slug, $locale);

        if ($pageVm === null) {
            abort(404);
        }

        $canonicalUrl = Route::has('pages.show')
            ? route('pages.show', ['locale' => $locale, 'slug' => $pageVm->slug])
            : null;
        $hreflangUrls = HreflangForListPages::build('pages.show', ['locale' => $locale, 'slug' => $pageVm->slug]);
        $seoMeta = $this->seoMetaFactory->forPageShow(
            $locale,
            $pageVm->title,
            $pageVm->bodyHtml ?? '',
            $canonicalUrl,
            $pageVm->seoTitle,
            $pageVm->seoDescription,
            $hreflangUrls
        );

        return view('Page::front.show', array_merge(
            ['pageVm' => $pageVm],
            $seoMeta->toViewArray()
        ));
    }

    /**
     * Display the About Us page.
     */
    public function about()
    {
        $locale = app()->getLocale() ?: config('locale.default', 'fa');
        $pageVm = ($this->getPageForFront)('about-us', $locale);

        if ($pageVm === null) {
            abort(404);
        }

        $canonicalUrl = Route::has('pages.about')
            ? route('pages.about', ['locale' => $locale])
            : null;
        $hreflangUrls = HreflangForListPages::build('pages.about', ['locale' => $locale]);
        $seoMeta = $this->seoMetaFactory->forPageShow(
            $locale,
            $pageVm->title,
            $pageVm->bodyHtml ?? '',
            $canonicalUrl,
            $pageVm->seoTitle,
            $pageVm->seoDescription,
            $hreflangUrls
        );

        // Reuse public module readers; a disabled optional module leaves its section hidden.
        $aboutServices = class_exists(PublicServiceCardsQuery::class) && Route::has('services.index')
            ? app(PublicServiceCardsQuery::class)->forLocale($locale, 5)
            : [];
        $aboutTeam = Route::has('team.show') && app()->bound(TeamQueryPortInterface::class)
            ? app(TeamQueryPortInterface::class)->getHomeTeamMembers($locale, 4)
            : [];

        return view('Page::front.about', array_merge(
            compact('pageVm', 'aboutServices', 'aboutTeam'),
            $seoMeta->toViewArray()
        ));
    }

    /**
     * Display the Contact Us page.
     */
    public function contact()
    {
        $locale = app()->getLocale() ?: config('locale.default', 'fa');
        $pageVm = ($this->getPageForFront)('contact-us', $locale);

        if ($pageVm === null) {
            abort(404);
        }

        $form = class_exists(GetFormBySlugHandler::class)
            ? app(GetFormBySlugHandler::class)->handle(new GetFormBySlugQuery('contact-us', $locale))
            : null;

        // No changes to the contact URL or to ordinary contact requests.
        $selectionRequested = request()->query->has('service_id') || request()->query->has('plan_id');
        $selection = $selectionRequested && app()->bound(FormSubmissionContextResolverInterface::class)
            ? app(FormSubmissionContextResolverInterface::class)->resolve('contact-us', $locale, [
            'type' => 'service_plan',
            'service_id' => request()->query('service_id'),
            'plan_id' => request()->query('plan_id'),
        ]) : null;

        $canonicalUrl = Route::has('pages.contact')
            ? route('pages.contact', ['locale' => $locale])
            : null;
        $hreflangUrls = HreflangForListPages::build('pages.contact', ['locale' => $locale]);
        $seoMeta = $this->seoMetaFactory->forPageShow(
            $locale,
            $pageVm->title,
            $pageVm->bodyHtml ?? '',
            $canonicalUrl,
            $pageVm->seoTitle,
            $pageVm->seoDescription,
            $hreflangUrls
        );

        return view('Page::front.contact', array_merge(
            [
                'pageVm' => $pageVm,
                'form' => $form,
                'selection' => $selection,
                'selectionUnavailable' => $selectionRequested && $selection === null,
            ],
            $seoMeta->toViewArray()
        ));
    }
}
