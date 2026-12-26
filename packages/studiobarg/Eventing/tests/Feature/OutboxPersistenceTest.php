<?php

declare(strict_types=1);

namespace Eventing\Tests\Feature;

use Eventing\Contracts\DeadLetterRepositoryInterface;
use Eventing\Contracts\EventBusInterface;
use Eventing\Contracts\EventRegistrarInterface;
use Eventing\Contracts\IdempotencyRepositoryInterface;
use Eventing\DeadLetter\DeadLetter;
use Eventing\Envelop\EventEnvelope;
use Eventing\EventBus\SyncEventBus;
use Eventing\Idempotency\Models\ProcessedEvent;
use Eventing\Outbox\Contracts\OutboxRepository;
use Eventing\Outbox\OutboxPublisher;
use Eventing\Outbox\OutboxRecord;
use Eventing\Outbox\OutboxRecordRepository;
use Eventing\Serialization\EventSerializer;
use Eventing\Support\BaseDomainEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class OutboxPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_migrations_create_portable_outbox_schema(): void
    {
        self::assertTrue(Schema::hasTable('outbox_records'));
        self::assertTrue(Schema::hasColumns('outbox_records', [
            'id', 'event_name', 'version', 'payload', 'occurred_at',
            'processing_at', 'published_at', 'failed_at', 'stack_trace',
            'attempts', 'status', 'available_at', 'fail_reason',
        ]));

        self::assertTrue(Schema::hasTable('dead_letters'));
        self::assertTrue(Schema::hasColumns('dead_letters', [
            'id', 'event_id', 'event_name', 'payload', 'error_message', 'stack_trace', 'failed_at',
        ]));

        self::assertTrue(Schema::hasTable('processed_events'));
        self::assertTrue(Schema::hasColumns('processed_events', [
            'id', 'event_id', 'processed_at',
        ]));
    }

    public function test_outbox_persists_publishes_and_enforces_idempotency_on_sqlite(): void
    {
        /** @var EventRegistrarInterface $registrar */
        $registrar = $this->app->make(EventRegistrarInterface::class);
        $registrar->register(OutboxSampleEvent::eventName(), OutboxSampleEvent::eventVersion(), OutboxSampleEvent::class);

        $handled = [];
        /** @var EventBusInterface $bus */
        $bus = $this->app->make(EventBusInterface::class);
        $bus->subscribe(OutboxSampleEvent::class, static function (OutboxSampleEvent $event) use (&$handled): void {
            $handled[] = $event->reference;
        });

        $event = new OutboxSampleEvent('ref-42', 'evt_custom_64char_portable_id_0123456789abcdef0123456789abcdef');
        $bus->publish($event);

        self::assertSame(['ref-42'], $handled);

        $record = OutboxRecord::query()->first();
        self::assertNotNull($record);
        self::assertSame('published', $record->status);
        self::assertNotNull($record->published_at);
        self::assertSame(1, $record->attempts);

        self::assertTrue(ProcessedEvent::query()->where('event_id', $event->eventId())->exists());

        // Re-storing an identical envelope should be skipped by idempotency guard without re-invoking listener.
        /** @var OutboxRepository $repository */
        $repository = $this->app->make(OutboxRepository::class);
        /** @var EventSerializer $serializer */
        $serializer = $this->app->make(EventSerializer::class);

        $repository->store(
            $event::eventName(),
            (string) $event::eventVersion(),
            $serializer->serialize(EventEnvelope::createFor($event)),
            $event->occurredAt()->format(DATE_ATOM),
        );

        /** @var OutboxPublisher $publisher */
        $publisher = $this->app->make(OutboxPublisher::class);
        $processedCount = $publisher->publishPending();

        self::assertSame(1, $processedCount);
        self::assertSame(['ref-42'], $handled);
        self::assertSame(2, OutboxRecord::query()->where('status', 'published')->count());
    }

    public function test_outbox_retries_and_moves_unregistered_event_to_dead_letter_on_sqlite(): void
    {
        config()->set('eventing.max_attempts', 2);
        config()->set('eventing.backoff', [0 => 0, 1 => 0, 2 => 0]);

        $repository = new OutboxRecordRepository();
        $publisher = new OutboxPublisher(
            repository: $repository,
            deadLetters: $this->app->make(DeadLetterRepositoryInterface::class),
            syncBus: $this->app->make(SyncEventBus::class),
            serializer: $this->app->make(EventSerializer::class),
            idempotency: $this->app->make(IdempotencyRepositoryInterface::class),
        );

        $eventId = 'evt_dead_letter_id_0123456789abcdef0123456789abcdef01234567';
        $payload = json_encode([
            'event_id' => $eventId,
            'event_name' => 'unregistered.test.event',
            'event_version' => 1,
            'occurred_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'payload' => ['foo' => 'bar'],
        ], JSON_THROW_ON_ERROR);

        $repository->store('unregistered.test.event', '1', $payload, (new \DateTimeImmutable())->format(DATE_ATOM));

        // Attempt 1 -> marked failed
        self::assertSame(1, $publisher->publishPending());
        $record = OutboxRecord::query()->firstOrFail();
        self::assertSame('failed', $record->status);
        self::assertSame(1, $record->attempts);
        self::assertNotNull($record->failed_at);
        self::assertStringContainsString('No event class registered', (string) $record->fail_reason);

        // Make immediately available for attempt 2
        $record->update(['available_at' => now()->subSecond()]);

        // Attempt 2 -> hits max_attempts (2) -> moved to dead_letters
        self::assertSame(1, $publisher->publishPending());
        $record->refresh();
        self::assertSame('dead', $record->status);
        self::assertSame(2, $record->attempts);

        $deadLetter = DeadLetter::query()->where('event_id', $eventId)->first();
        self::assertNotNull($deadLetter);
        self::assertSame('unregistered.test.event', $deadLetter->event_name);
    }
}

final class OutboxSampleEvent extends BaseDomainEvent
{
    public function __construct(
        public readonly string $reference,
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'eventing.test.outbox_sample';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return ['reference' => $this->reference];
    }

    public static function fromPayload(array $payload): static
    {
        return new static((string) ($payload['reference'] ?? ''));
    }
}
