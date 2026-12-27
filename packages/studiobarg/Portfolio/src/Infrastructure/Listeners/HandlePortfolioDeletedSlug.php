<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Listeners;

use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioDeletedIntegrationEvent;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;

final readonly class HandlePortfolioDeletedSlug
{
    public function __construct(
        private EntitySlugSyncService $syncService,
    ) {}

    public function handle(PortfolioDeletedIntegrationEvent $event): void
    {
        $this->syncService->deactivateForEntity('portfolio', (string) $event->portfolioId);
    }
}
