<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Studiobarg\Page\Application\IntegrationEvents\PageCreatedIntegration;
use Studiobarg\Page\Application\IntegrationEvents\PageUpdatedIntegration;
use Studiobarg\Page\Domain\Entities\Page;
use Studiobarg\Page\Domain\Repositories\PageRepositoryInterface;
use Studiobarg\Page\Domain\ValueObjects\PageSlug;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;

class PageApplicationService
{
    public function __construct(
        private PageRepositoryInterface $repository,
        private UpsertPageTranslationsService $upsertTranslations,
        private Dispatcher $events,
        private ReplacePageFaqItemsService $replaceFaqItems,
        private PageMediaService $mediaService,
    ) {
    }

    public function createPage(
        string $title,
        ?string $slug = null,
        ?string $content = null,
        array $translations = [],
        array $extraData = []
    ): Page {
        $pageSlug = $slug 
            ? PageSlug::fromString($slug)
            : PageSlug::fromTitle($title);

        if ($this->repository->existsBySlug($pageSlug)) {
            throw new \InvalidArgumentException('Page with this slug already exists');
        }

        $page = new Page($title, $pageSlug, $content, null, $extraData['template'] ?? 'default');

        $savedPage = DB::transaction(function () use ($page, $translations, $extraData): Page {
            $saved = $this->repository->save($page);

            if (!empty($translations)) {
                ($this->upsertTranslations)($saved->getId(), $translations);
            }

            $pageModel = EloquentPage::find($saved->getId());
            if ($pageModel !== null) {
                // 1. Save SEO data (if provided)
                if (!empty($extraData['seo_data']) && is_array($extraData['seo_data'])) {
                    $pageModel->saveSeo($extraData['seo_data']);
                }

                // 2. Sync FAQs (using injected ReplacePageFaqItemsService) if provided
                if (!empty($extraData['faqs']) && is_array($extraData['faqs'])) {
                    $this->syncFaqs($saved->getId(), $extraData['faqs']);
                }

                // 3. Attach/Sync Media (Hero, Gallery, Section Images) if provided
                $this->mediaService->syncMedia($pageModel, $extraData);
            }

            return $saved;
        });

        $this->events->dispatch(new PageCreatedIntegration(
            pageId: $savedPage->getId(),
            translations: $translations,
        ));

        return $savedPage;
    }

    public function updatePage(
        string $id,
        string $title,
        ?string $slug = null,
        ?string $content = null,
        array $translations = [],
        array $extraData = []
    ): Page {
        $page = $this->repository->findById($id);
        
        if (!$page) {
            throw new \InvalidArgumentException('Page not found');
        }

        $pageSlug = $slug 
            ? PageSlug::fromString($slug)
            : $page->getSlug();

        // Check if slug is being changed and if it's unique
        if (!$page->getSlug()->equals($pageSlug) && $this->repository->existsBySlug($pageSlug, $id)) {
            throw new \InvalidArgumentException('Page with this slug already exists');
        }

        $page->updateTitle($title);
        $page->updateSlug($pageSlug);
        $page->updateContent($content);
        $page->updateTemplate($extraData['template'] ?? 'default');

        $savedPage = DB::transaction(function () use ($page, $translations, $extraData): Page {
            $saved = $this->repository->save($page);

            if (!empty($translations)) {
                ($this->upsertTranslations)($saved->getId(), $translations);
            }

            $pageModel = EloquentPage::find($saved->getId());
            if ($pageModel !== null) {
                // 1. Save SEO data (if provided)
                if (!empty($extraData['seo_data']) && is_array($extraData['seo_data'])) {
                    $pageModel->saveSeo($extraData['seo_data']);
                }

                // 2. Sync FAQs (using injected ReplacePageFaqItemsService) if provided
                if (!empty($extraData['faqs']) && is_array($extraData['faqs'])) {
                    $this->syncFaqs($saved->getId(), $extraData['faqs']);
                }

                // 3. Attach/Sync Media (Hero, Gallery, Section Images) if provided
                $this->mediaService->syncMedia($pageModel, $extraData);
            }

            return $saved;
        });

        $this->events->dispatch(new PageUpdatedIntegration(
            pageId: $savedPage->getId(),
            translations: $translations,
        ));

        return $savedPage;
    }

    public function deletePage(string $id): bool
    {
        $page = $this->repository->findById($id);
        
        if (!$page) {
            return false;
        }

        $deleted = $this->repository->delete($page);

        if ($deleted) {
            $this->events->dispatch(new \Studiobarg\Page\Application\IntegrationEvents\PageDeletedIntegration(
                pageId: $id
            ));
        }

        return $deleted;
    }

    public function getPageBySlug(string $slug): ?Page
    {
        try {
            $pageSlug = PageSlug::fromString($slug);
            return $this->repository->findBySlug($pageSlug);
        } catch (\InvalidArgumentException $e) {
            return null;
        }
    }

    public function getPageById(string $id): ?Page
    {
        return $this->repository->findById($id);
    }

    public function getAllPages(): array
    {
        return $this->repository->findAll();
    }

    public function getPagesPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage);
    }

    private function syncFaqs(string $pageId, array $faqs): void
    {
        if (!is_array($faqs)) {
            return;
        }

        foreach ($faqs as $locale => $items) {
            if (!is_array($items)) {
                continue;
            }
            ($this->replaceFaqItems)($pageId, (string) $locale, array_values($items));
        }
    }
}
