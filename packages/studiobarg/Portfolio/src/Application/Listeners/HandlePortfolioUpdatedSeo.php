<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioUpdatedIntegrationEvent;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandlePortfolioUpdatedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(PortfolioUpdatedIntegrationEvent $event): void
    {
        try {
            $this->seoSyncService->syncUpdated(
                seoableId: $event->portfolioId,
                seoableType: PortfolioModel::class,
                context: 'portfolio',
                translations: $event->translations,
                schemaType: 'CreativeWork',
                sitemapPriority: 0.7,
                sitemapChangefreq: 'monthly',
            );
        } catch (\Throwable $e) {
            Log::error('[HandlePortfolioUpdatedSeo] Failed', [
                'portfolioId' => $event->portfolioId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
