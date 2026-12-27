<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Illuminate\Support\Str;
use Studiobarg\Notification\Application\Commands\UpdateNotificationStatusCommand;
use Studiobarg\Notification\Domain\Entities\NotificationLog;
use Studiobarg\Notification\Domain\Exceptions\NotificationLogNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationLogRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\DeliveryStatus;

final class UpdateNotificationStatusHandler
{
    public function __construct(
        private readonly NotificationLogRepositoryInterface $logRepository,
        private readonly NotificationRepositoryInterface $notificationRepository,
    ) {}

    public function handle(UpdateNotificationStatusCommand $command): string
    {
        $status = DeliveryStatus::fromString($command->status);
        $log = $this->logRepository->findByProviderReferenceId($command->providerReferenceId);

        if ($log === null) {
            if ($command->notificationId === null || trim($command->notificationId) === '') {
                throw NotificationLogNotFoundException::byProviderReferenceId($command->providerReferenceId);
            }

            $log = NotificationLog::create(
                id: (string) Str::uuid(),
                notificationId: $command->notificationId,
                providerReferenceId: $command->providerReferenceId,
                status: DeliveryStatus::sent(),
            );
        }

        $log->updateStatus($status, $command->errorMessage);
        $this->logRepository->save($log);

        if ($status->isFailed()) {
            $this->syncNotificationFailure($log->getNotificationId(), $command->errorMessage);
        }

        return $log->getId();
    }

    private function syncNotificationFailure(string $notificationId, ?string $errorMessage): void
    {
        $notification = $this->notificationRepository->findById($notificationId);

        if ($notification === null) {
            return;
        }

        if ($notification->getStatus()->isFailed() || $notification->getStatus()->isRead()) {
            return;
        }

        try {
            $notification->markAsFailed($errorMessage ?? 'Provider reported delivery failure');
            $this->notificationRepository->save($notification);
        } catch (\Throwable) {
            // Illegal transition — leave message as-is; log remains source of truth for delivery.
        }
    }
}
