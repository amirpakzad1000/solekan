<?php

declare(strict_types=1);

namespace Studiobarg\Page\Presentation\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Studiobarg\Page\Application\Services\PageApplicationService;
use Studiobarg\Page\Domain\Repositories\PageFaqRepositoryInterface;
use Studiobarg\Page\Domain\Entities\Page;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Page\Presentation\Http\Requests\StorePageRequest;
use Studiobarg\Page\Presentation\Http\Requests\UpdatePageRequest;

class PageController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private PageApplicationService $pageService,
        private PageFaqRepositoryInterface $faqRepository
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        \Log::info('Admin PageController::index started');
        try {
            $this->authorize('viewAny', EloquentPage::class);
            \Log::info('Admin PageController::index authorized');
            
            // Use Model directly for pagination in admin view
            // This is acceptable in Presentation layer for view compatibility
            // Eager load seoMeta to prevent N+1 queries
            $pages = EloquentPage::with('seoMeta')->latest()->paginate(15);
            \Log::info('Admin PageController::index pages fetched', ['count' => $pages->count()]);
            
            return view('Page::admin.index', compact('pages'));
        } catch (\Throwable $e) {
            \Log::error('Admin PageController::index failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', EloquentPage::class);

        $supportedLocales = config('locale.supported', ['fa', 'en']);
        $translationsByLocale = [];
        foreach ($supportedLocales as $locale) {
            $translationsByLocale[$locale] = [
                'title' => '',
                'body_html' => '',
                'seo_title' => '',
                'seo_description' => '',
                'slug' => '',
            ];
        }

        return view('Page::admin.create', [
            'translationsByLocale' => $translationsByLocale,
            'supportedLocales' => $supportedLocales,
            'heroUrl' => null,
            'galleryItems' => [],
            'sectionImagePreviews' => [],
            'aboutSectionKeys' => EloquentPage::ABOUT_SECTION_COLLECTIONS,
            'showAboutSectionImages' => true,
            'faqsByLocale' => [],
            'showFaqPanel' => true,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePageRequest $request)
    {
        $this->authorize('create', EloquentPage::class);

        try {
            $data = $request->validated();
            $page = $this->pageService->createPage(
                $data['title'],
                $data['slug'] ?? null,
                $data['content'] ?? null,
                $data['translations'] ?? [],
                $data
            );

            return redirect()->route('admin.pages.show', $page->getId())
                ->with('success', 'صفحه با موفقیت ایجاد شد.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'خطا در ایجاد صفحه: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $pageModel = EloquentPage::with('seoMeta')->findOrFail($id);
        
        $this->authorize('view', $pageModel);

        $page = $this->pageService->getPageById($id);
        
        return view('Page::admin.show', compact('page', 'pageModel'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $pageModel = EloquentPage::with(['seoMeta', 'translations', 'slugs'])->findOrFail($id);
        $this->authorize('update', $pageModel);

        $page = $this->pageService->getPageById($id);
        $supportedLocales = config('locale.supported', ['fa', 'en']);
        $translationsByLocale = [];
        foreach ($supportedLocales as $locale) {
            $t = $pageModel->translations->firstWhere('locale', $locale);
            $translationsByLocale[$locale] = [
                'title' => $t->title ?? '',
                'body_html' => $t->body_html ?? '',
                'seo_title' => $t->seo_title ?? '',
                'seo_description' => $t->seo_description ?? '',
                'slug' => $pageModel->slugs->firstWhere('locale', $locale)?->slug ?? '',
            ];
        }

        $heroUrl = null;
        if (method_exists($pageModel, 'getFirstMedia')) {
            $hero = $pageModel->getFirstMedia('hero');
            $heroUrl = $hero ? $hero->getUrl() : null;
        }
        $galleryItems = [];
        if (method_exists($pageModel, 'getMedia')) {
            foreach ($pageModel->getMedia('gallery') as $media) {
                $galleryItems[] = [
                    'id' => $media->id,
                    'url' => $media->getUrl(),
                    'order' => $media->order_column ?? 0,
                ];
            }
            usort($galleryItems, fn ($a, $b) => $a['order'] <=> $b['order']);
        }

        $sectionImagePreviews = [];
        if (method_exists($pageModel, 'getFirstMedia')) {
            foreach (EloquentPage::ABOUT_SECTION_COLLECTIONS as $collection) {
                $media = $pageModel->getFirstMedia($collection);
                if ($media !== null) {
                    $url = $media->getUrl();
                    if ($url !== null && $url !== '') {
                        $sectionImagePreviews[$collection] = $url;
                    }
                }
            }
        }

        $faqsByLocale = [];
        foreach ($supportedLocales as $locale) {
            $faqsByLocale[$locale] = $this->faqRepository->listByPageAndLocale($pageModel->id, $locale);
        }

        return view('Page::admin.edit', [
            'page' => $page,
            'pageModel' => $pageModel,
            'translationsByLocale' => $translationsByLocale,
            'supportedLocales' => $supportedLocales,
            'heroUrl' => $heroUrl,
            'galleryItems' => $galleryItems,
            'sectionImagePreviews' => $sectionImagePreviews,
            'aboutSectionKeys' => EloquentPage::ABOUT_SECTION_COLLECTIONS,
            'showAboutSectionImages' => true,
            'faqsByLocale' => $faqsByLocale,
            'showFaqPanel' => true,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePageRequest $request, string $id)
    {
        $pageModel = EloquentPage::findOrFail($id);
        $this->authorize('update', $pageModel);

        try {
            $data = $request->validated();
            $page = $this->pageService->updatePage(
                $id,
                $data['title'],
                $data['slug'] ?? null,
                $data['content'] ?? null,
                $data['translations'] ?? [],
                $data
            );

            return redirect()->route('admin.pages.show', $page->getId())
                ->with('success', 'صفحه با موفقیت ویرایش شد.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'خطا در ویرایش صفحه: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $pageModel = EloquentPage::findOrFail($id);
        $this->authorize('delete', $pageModel);

        try {
            $this->pageService->deletePage($id);
            return redirect()->route('admin.pages.index')
                ->with('success', 'صفحه حذف شد.');
        } catch (\Exception $e) {
            return back()
                ->with('error', 'خطا در حذف صفحه: ' . $e->getMessage());
        }
    }
}

