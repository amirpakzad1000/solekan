<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Illuminate\Support\Str;
use Studiobarg\Notification\Domain\Contracts\NotificationChannelResolverInterface;
use Studiobarg\Notification\Domain\Entities\NotificationLog;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Events\NotificationFailed;
use Studiobarg\Notification\Domain\Events\NotificationQueued;
use Studiobarg\Notification\Domain\Events\NotificationSent;
use Studiobarg\Notification\Domain\Exceptions\NotificationNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationLogRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\Services\NotificationTrackerService;
use Studiobarg\Notification\Domain\ValueObjects\DeliveryStatus;
use Throwable;

/**
 * Invoked by the Infrastructure queue job. Orchestrates channel strategy + status transitions.
 */
final class ProcessNotificationDeliveryHandler
{
    public function __construct(
        private readonly NotificationRepositoryInterface $repository,
        private readonly NotificationLogRepositoryInterface $logRepository,
        private readonly NotificationChannelResolverInterface $channelResolver,
        private readonly NotificationTrackerService $tracker,
        private readonly NotificationEventPublisherInterface $eventBus,
    ) {}

    public function handle(string $notificationId): void
    {
        $notification = $this->repository->findById($notificationId);

        if ($notification === null) {
            throw NotificationNotFoundException::byId($notificationId);
        }

        if ($notification->getStatus()->isSent() || $notification->getStatus()->isRead()) {
            return;
        }

        try {
            if ($notification->getStatus()->isPending() || $notification->getStatus()->isFailed()) {
                if ($notification->getStatus()->isFailed()) {
                    $notification->retry();
                }
                $notification->markAsQueued();
                $this->repository->save($notification);
                $this->publishDomainEvents($notification);
            }

            $channel = $this->channelResolver->resolve($notification->getChannel());

            if ($this->applyTracking($notification)) {
                $this->repository->save($notification);
            }

            $channel->send($notification);

            $notification->markAsSent();
            $this->repository->save($notification);
            $this->recordDeliveryLog($notification);
            $this->publishDomainEvents($notification);
        } catch (Throwable $e) {
            $fresh = $this->repository->findById($notificationId) ?? $notification;

            if (! $fresh->getStatus()->isFailed()) {
                try {
                    $fresh->markAsFailed($e->getMessage());
                } catch (Throwable) {
                    // already failed / illegal transition — ignore
                }
                $this->repository->save($fresh);
                $this->publishDomainEvents($fresh);
            }

            throw $e;
        }
    }

    /**
     * Issues the per-message tracking code and rewrites body links into tracked
     * URLs before the transport sees them.
     *
     * The open pixel is transport markup rather than body content: NotificationMail
     * escapes the body, so EmailChannel appends the pixel outside the escaped text.
     */
    private function applyTracking(NotificationMessage $notification): bool
    {
        if ($notification->getChannel()->isDatabase()
            || ! config('notification.routes.tracking', false)
            || ! config('notification.tracking.enabled', false)) {
            return false;
        }

        $codeIssued = ! $notification->hasTrackingCode();

        if ($codeIssued) {
            $notification->assignTrackingCode($this->tracker->generateTrackingCode());
        }

        $tracked = $this->tracker->injectClickLinks(
            $notification->getPayload()->getBody(),
            (string) $notification->getTrackingCode()
        );

        $bodyChanged = $notification->applyTrackedBody($tracked);

        // A freshly issued code must be persisted even when the body has no links to rewrite.
        return $codeIssued || $bodyChanged;
    }

    private function recordDeliveryLog(NotificationMessage $notification): void
    {
        if ($notification->getChannel()->isDatabase()) {
            return;
        }

        $data = $notification->getPayload()->getData();
        $providerReferenceId = isset($data['provider_reference_id'])
            && is_string($data['provider_reference_id'])
            && trim($data['provider_reference_id']) !== ''
            ? trim($data['provider_reference_id'])
            : (string) Str::uuid();

        $existing = $this->logRepository->findByProviderReferenceId($providerReferenceId);

        if ($existing !== null) {
            return;
        }

        $log = NotificationLog::create(
            id: (string) Str::uuid(),
            notificationId: $notification->getId(),
            providerReferenceId: $providerReferenceId,
            status: DeliveryStatus::sent(),
        );

        $this->logRepository->save($log);
    }

    private function publishDomainEvents(NotificationMessage $notification): void
    {
        foreach ($notification->pullEvents() as $event) {
            if ($event instanceof NotificationQueued) {
                continue;
            }

            if ($event instanceof NotificationSent) {
                $this->eventBus->publish($event);
            }

            if ($event instanceof NotificationFailed) {
                $this->eventBus->publish($event);
            }
        }
    }
}
