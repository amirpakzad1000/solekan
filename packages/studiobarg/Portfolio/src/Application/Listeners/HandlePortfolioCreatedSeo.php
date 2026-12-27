<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioCreatedIntegrationEvent;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandlePortfolioCreatedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(PortfolioCreatedIntegrationEvent $event): void
    {
        try {
            $this->seoSyncService->syncCreated(
                seoableId: $event->portfolioId,
                seoableType: PortfolioModel::class,
                context: 'portfolio',
                translations: $event->translations,
                schemaType: 'CreativeWork',
                sitemapPriority: 0.7,
                sitemapChangefreq: 'monthly',
            );
        } catch (\Throwable $e) {
            Log::error('[HandlePortfolioCreatedSeo] Failed', [
                'portfolioId' => $event->portfolioId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
