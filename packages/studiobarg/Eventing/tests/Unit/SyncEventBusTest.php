<?php

declare(strict_types=1);

namespace Eventing\Tests\Unit;

use Eventing\EventBus\SyncEventBus;
use Eventing\Support\BaseDomainEvent;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class SyncEventBusTest extends TestCase
{
    public function test_dispatches_to_callable_class_string_and_object_listeners(): void
    {
        $container = new Container();
        $bus = new SyncEventBus($container);

        $received = [];

        $callableListener = static function (SampleDomainEvent $event) use (&$received): void {
            $received[] = 'callable:' . $event->orderId;
        };

        $objectListener = new class ($received) {
            public function __construct(private array &$received) {}

            public function handle(SampleDomainEvent $event): void
            {
                $this->received[] = 'object:' . $event->orderId;
            }
        };

        $recordingClassListener = new RecordingClassListener();
        $container->instance(RecordingClassListener::class, $recordingClassListener);

        $bus->subscribe(SampleDomainEvent::class, $callableListener);
        $bus->subscribe(SampleDomainEvent::class, RecordingClassListener::class);
        $bus->subscribe(SampleDomainEvent::class, $objectListener);

        self::assertSame(3, $bus->listenerCount(SampleDomainEvent::class));

        $bus->dispatch(new SampleDomainEvent('ord-101'));

        self::assertSame(['callable:ord-101', 'object:ord-101'], $received);
        self::assertSame(['class:ord-101'], $recordingClassListener->items);
    }

    public function test_publish_many_dispatches_all_events_in_order(): void
    {
        $bus = new SyncEventBus(new Container());
        $seen = [];

        $bus->subscribe(SampleDomainEvent::class, static function (SampleDomainEvent $event) use (&$seen): void {
            $seen[] = $event->orderId;
        });

        $bus->publishMany([
            new SampleDomainEvent('ord-1'),
            new SampleDomainEvent('ord-2'),
        ]);

        self::assertSame(['ord-1', 'ord-2'], $seen);
    }

    public function test_isolates_listener_exceptions_so_subsequent_listeners_still_execute(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('error')
            ->with(
                self::stringContains('SyncEventBus'),
                self::callback(static fn (array $context): bool => ($context['error'] ?? null) === 'Listener boom')
            );

        $bus = new SyncEventBus(new Container(), $logger);
        $executed = [];

        $bus->subscribe(SampleDomainEvent::class, static function (): void {
            throw new \RuntimeException('Listener boom');
        });

        $bus->subscribe(SampleDomainEvent::class, static function (SampleDomainEvent $event) use (&$executed): void {
            $executed[] = 'second:' . $event->orderId;
        });

        $bus->subscribe(SampleDomainEvent::class, new class ($executed) {
            public function __construct(private array &$executed) {}

            public function handle(SampleDomainEvent $event): void
            {
                $this->executed[] = 'third:' . $event->orderId;
            }
        });

        $bus->dispatch(new SampleDomainEvent('ord-500'));

        self::assertSame(['second:ord-500', 'third:ord-500'], $executed);
    }

    public function test_rejects_invalid_listener(): void
    {
        $bus = new SyncEventBus(new Container());

        $this->expectException(\InvalidArgumentException::class);
        $bus->subscribe(SampleDomainEvent::class, 'not_a_class_or_callable');
    }
}

final class SampleDomainEvent extends BaseDomainEvent
{
    public function __construct(
        public readonly string $orderId,
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'sample.order.created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return ['order_id' => $this->orderId];
    }

    public static function fromPayload(array $payload): static
    {
        return new static((string) ($payload['order_id'] ?? ''));
    }
}

final class RecordingClassListener
{
    /** @var list<string> */
    public array $items = [];

    public function handle(SampleDomainEvent $event): void
    {
        $this->items[] = 'class:' . $event->orderId;
    }
}
