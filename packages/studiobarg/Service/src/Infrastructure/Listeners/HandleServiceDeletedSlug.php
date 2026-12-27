<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Listeners;

use Studiobarg\Service\Application\IntegrationEvents\ServiceDeletedIntegrationEvent;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;

final readonly class HandleServiceDeletedSlug
{
    public function __construct(
        private EntitySlugSyncService $syncService,
    ) {}

    public function handle(ServiceDeletedIntegrationEvent $event): void
    {
        $locales = array_keys($event->translations);
        $this->syncService->deactivateForEntity('service', (string) $event->serviceId, $locales);
    }
}
