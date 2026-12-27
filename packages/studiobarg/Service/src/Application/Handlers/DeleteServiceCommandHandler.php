<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Support\Facades\DB;
use Psr\Log\LoggerInterface;
use Studiobarg\Service\Application\Commands\DeleteService\DeleteServiceCommand;
use Studiobarg\Service\Application\IntegrationEvents\ServiceDeletedIntegrationEvent;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;

final class DeleteServiceCommandHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $repository,
        private readonly EventBusInterface          $eventBus,
        private readonly LoggerInterface            $logger,
    ) {}

    public function handle(DeleteServiceCommand $command): void
    {
        DB::transaction(function () use ($command) {
            $serviceId = $command->serviceId;
            $forceDelete = $command->forceDelete;

            // 1. Retrieve service (including soft-deleted for force delete)
            $service = $this->repository->findById($serviceId, withTrashed: $forceDelete);
            if ($service === null) {
                throw new \InvalidArgumentException("Service not found: {$serviceId}");
            }

            // 2. Get translations before deletion
            $translations = $this->repository->getTranslations($serviceId);

            // 3. Delete service
            if ($forceDelete) {
                $this->repository->forceDelete($serviceId);
            } else {
                $this->repository->softDelete($serviceId);
            }

            // 4. Publish Integration Event (log error without rollback)
            try {
                $this->eventBus->publish(new ServiceDeletedIntegrationEvent(
                    serviceId:    $serviceId,
                    categoryId:   $service->getCategoryId(),
                    translations: $translations,
                    forceDelete:  $forceDelete,
                ));
            } catch (\Throwable $e) {
                $this->logger->error('Failed to publish ServiceDeletedIntegrationEvent', [
                    'serviceId'   => $serviceId,
                    'forceDelete' => $forceDelete,
                    'error'       => $e->getMessage(),
                ]);
            }
        });
    }
}
