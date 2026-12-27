<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Page\Application\IntegrationEvents\PageUpdatedIntegration;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandlePageUpdatedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(PageUpdatedIntegration $event): void
    {
        try {
            $this->seoSyncService->syncUpdated(
                seoableId: $event->pageId,
                seoableType: EloquentPage::class,
                context: 'page',
                translations: $event->translations,
                schemaType: 'WebPage',
                sitemapPriority: 0.6,
                sitemapChangefreq: 'monthly',
            );
        } catch (\Throwable $e) {
            Log::error('[HandlePageUpdatedSeo] Failed', [
                'pageId' => $event->pageId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
