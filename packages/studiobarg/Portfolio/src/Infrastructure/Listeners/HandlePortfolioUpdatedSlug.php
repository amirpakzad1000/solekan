<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Listeners;

use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioUpdatedIntegration;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioUpdatedIntegrationEvent;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;

final readonly class HandlePortfolioUpdatedSlug
{
    public function __construct(
        private EntitySlugSyncService $syncService,
    ) {}

    public function handle(PortfolioUpdatedIntegrationEvent|PortfolioUpdatedIntegration $event): void
    {
        $this->syncService->syncUpdated(
            modelType: 'portfolio',
            modelId: (string) $event->portfolioId,
            translations: $event->translations,
            oldTranslations: $event->oldTranslations ?? [],
            patternType: 'portfolio',
            maxRetries: 3,
            retryDelaySeconds: 0,
        );
    }
}
