<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Listeners;

use Studiobarg\Service\Application\IntegrationEvents\ServiceCreatedIntegration;
use Studiobarg\Service\Application\IntegrationEvents\ServiceCreatedIntegrationEvent;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;

final readonly class HandleServiceCreatedSlug
{
    public function __construct(
        private EntitySlugSyncService $syncService,
    ) {}

    public function handle(ServiceCreatedIntegrationEvent|ServiceCreatedIntegration $event): void
    {
        $this->syncService->syncCreated(
            modelType: 'service',
            modelId: (string) $event->serviceId,
            translations: $event->translations,
            patternType: 'service',
            maxRetries: 3,
            retryDelaySeconds: 0,
        );
    }
}
