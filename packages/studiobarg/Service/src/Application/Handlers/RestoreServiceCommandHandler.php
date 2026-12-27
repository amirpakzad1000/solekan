<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Support\Facades\DB;
use Psr\Log\LoggerInterface;
use Studiobarg\Service\Application\Commands\RestoreService\RestoreServiceCommand;
use Studiobarg\Service\Application\IntegrationEvents\ServiceRestoredIntegrationEvent;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;

final class RestoreServiceCommandHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $repository,
        private readonly EventBusInterface          $eventBus,
        private readonly LoggerInterface            $logger,
    ) {}

    public function handle(RestoreServiceCommand $command): void
    {
        DB::transaction(function () use ($command) {
            $serviceId = $command->serviceId;

            // 1. Check service exists in trashed
            $service = $this->repository->findById($serviceId, withTrashed: true);
            if ($service === null) {
                throw new \InvalidArgumentException("Service not found: {$serviceId}");
            }

            // 2. Restore service
            $this->repository->restore($serviceId);

            // 3. Get translations
            $translations = $this->repository->getTranslations($serviceId);

            // 4. Publish Integration Event (try-catch: log error without rollback)
            try {
                $this->eventBus->publish(new ServiceRestoredIntegrationEvent(
                    serviceId:    $serviceId,
                    categoryId:   $service->getCategoryId(),
                    translations: $translations,
                ));
            } catch (\Throwable $e) {
                $this->logger->error('Failed to publish ServiceRestoredIntegrationEvent', [
                    'serviceId' => $serviceId,
                    'error'     => $e->getMessage(),
                ]);
            }
        });
    }
}
