<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Listeners;

use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegration;
use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegrationEvent;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;

final readonly class HandleServiceUpdatedSlug
{
    public function __construct(
        private EntitySlugSyncService $syncService,
    ) {}

    public function handle(ServiceUpdatedIntegrationEvent|ServiceUpdatedIntegration $event): void
    {
        $this->syncService->syncUpdated(
            modelType: 'service',
            modelId: (string) $event->serviceId,
            translations: $event->translations,
            oldTranslations: $event->oldTranslations ?? [],
            patternType: 'service',
            maxRetries: 3,
            retryDelaySeconds: 0,
        );
    }
}
