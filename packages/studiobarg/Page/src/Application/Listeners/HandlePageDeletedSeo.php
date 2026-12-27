<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Page\Application\IntegrationEvents\PageDeletedIntegration;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandlePageDeletedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(PageDeletedIntegration $event): void
    {
        try {
            $this->seoSyncService->syncDeleted(
                seoableId: $event->pageId,
                seoableType: EloquentPage::class,
                forceDelete: true,
            );
        } catch (\Throwable $e) {
            Log::error('[HandlePageDeletedSeo] Failed', [
                'pageId' => $event->pageId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
