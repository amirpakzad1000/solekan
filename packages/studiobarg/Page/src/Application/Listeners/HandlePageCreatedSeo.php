<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Page\Application\IntegrationEvents\PageCreatedIntegration;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandlePageCreatedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(PageCreatedIntegration $event): void
    {
        try {
            $this->seoSyncService->syncCreated(
                seoableId: $event->pageId,
                seoableType: EloquentPage::class,
                context: 'page',
                translations: $event->translations,
                schemaType: 'WebPage',
                sitemapPriority: 0.6,
                sitemapChangefreq: 'monthly',
            );
        } catch (\Throwable $e) {
            Log::error('[HandlePageCreatedSeo] Failed', [
                'pageId' => $event->pageId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
