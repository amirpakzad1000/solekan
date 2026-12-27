<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Listeners;

use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioCreatedIntegration;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioCreatedIntegrationEvent;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;

final readonly class HandlePortfolioCreatedSlug
{
    public function __construct(
        private EntitySlugSyncService $syncService,
    ) {}

    public function handle(PortfolioCreatedIntegrationEvent|PortfolioCreatedIntegration $event): void
    {
        $this->syncService->syncCreated(
            modelType: 'portfolio',
            modelId: (string) $event->portfolioId,
            translations: $event->translations,
            patternType: 'portfolio',
            maxRetries: 3,
            retryDelaySeconds: 0,
        );
    }
}
