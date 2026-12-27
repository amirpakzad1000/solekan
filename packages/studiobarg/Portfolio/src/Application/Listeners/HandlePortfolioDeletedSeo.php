<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioDeletedIntegrationEvent;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandlePortfolioDeletedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(PortfolioDeletedIntegrationEvent $event): void
    {
        try {
            $this->seoSyncService->syncDeleted(
                seoableId: $event->portfolioId,
                seoableType: PortfolioModel::class,
                forceDelete: true,
            );
        } catch (\Throwable $e) {
            Log::error('[HandlePortfolioDeletedSeo] Failed', [
                'portfolioId' => $event->portfolioId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
