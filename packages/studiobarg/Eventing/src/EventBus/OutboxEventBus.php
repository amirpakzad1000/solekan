<?php

declare(strict_types=1);

namespace Eventing\EventBus;

use Eventing\Contracts\DomainEvent;
use Eventing\Contracts\EventBusInterface;
use Eventing\Envelop\EventEnvelope;
use Eventing\Outbox\Contracts\OutboxRepository;
use Eventing\Outbox\OutboxPublisher;
use Eventing\Serialization\EventSerializer;
use Illuminate\Support\Facades\DB;

/**
 * Writes events to the outbox table and schedules processing.
 *
 * If a database transaction is active the processing is deferred via
 * DB::afterCommit() so the outbox record and the business data are
 * always committed together before the publisher reads them.
 *
 * OutboxPublisher is injected (not resolved via app()) to keep the
 * dependency graph explicit and testable.
 */
final class OutboxEventBus implements EventBusInterface
{
    public function __construct(
        private readonly OutboxRepository $repository,
        private readonly EventSerializer  $serializer,
        private readonly EventBusInterface $syncBus,
        private readonly OutboxPublisher  $publisher,
    ) {}

    public function publish(DomainEvent $event): void
    {
        $envelope = EventEnvelope::createFor($event);

        $this->repository->store(
            $envelope->eventName,
            (string) $envelope->version,
            $this->serializer->serialize($envelope),
            $envelope->occurredAt->format(DATE_ATOM),
        );

        $this->scheduleProcessing();
    }

    public function publishMany(iterable $events): void
    {
        foreach ($events as $event) {
            $envelope = EventEnvelope::createFor($event);

            $this->repository->store(
                $envelope->eventName,
                (string) $envelope->version,
                $this->serializer->serialize($envelope),
                $envelope->occurredAt->format(DATE_ATOM),
            );
        }

        // One scheduleProcessing call for the whole batch.
        $this->scheduleProcessing();
    }

    public function subscribe(string $eventClass, callable|string|object $listener): void
    {
        // Listeners are registered on SyncEventBus, not the outbox bus.
        $this->syncBus->subscribe($eventClass, $listener);
    }

    public function dispatch(DomainEvent $event): void
    {
        $this->syncBus->publish($event);
    }

    // ------------------------------------------------------------------
    // PRIVATE
    // ------------------------------------------------------------------

    private function scheduleProcessing(): void
    {
        // Explicit opt-in; otherwise the outbox worker/cron owns dispatch.
        if (!config('eventing.dispatch_immediately', false)) {
            return;
        }

        $publisher = $this->publisher;

        if (DB::transactionLevel() > 0) {
            DB::afterCommit(static fn () => $publisher->publishPending());
            return;
        }

        $publisher->publishPending();
    }
}
