<?php

declare(strict_types=1);

namespace Eventing\EventBus;

use Eventing\Contracts\DomainEvent;
use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Container\Container;
use Psr\Log\LoggerInterface;

/**
 * In-process synchronous event bus.
 *
 * Listeners are callable; class-string listeners are resolved through
 * the injected Container so this class does not depend on the app() helper.
 * Each listener invocation is isolated so a failing listener is logged
 * without preventing subsequent listeners from executing.
 */
final class SyncEventBus implements EventBusInterface
{
    /** @var array<class-string, list<callable>> */
    private array $listeners = [];

    public function __construct(
        private readonly Container $container,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    public function subscribe(string $eventClass, callable|string|object $listener): void
    {
        $this->listeners[$eventClass][] = $this->resolveListener($listener);
    }

    public function dispatch(DomainEvent $event): void
    {
        foreach ($this->listeners[get_class($event)] ?? [] as $listener) {
            try {
                $listener($event);
            } catch (\Throwable $e) {
                $this->reportListenerFailure($event, $e);
            }
        }
    }

    public function publish(DomainEvent $event): void
    {
        $this->dispatch($event);
    }

    public function publishMany(iterable $events): void
    {
        foreach ($events as $event) {
            $this->dispatch($event);
        }
    }

    public function listenerCount(string $eventClass): int
    {
        return count($this->listeners[$eventClass] ?? []);
    }

    // ------------------------------------------------------------------
    // PRIVATE
    // ------------------------------------------------------------------

    private function resolveListener(callable|string|object $listener): callable
    {
        // Class-string → resolve from container.
        if (is_string($listener) && class_exists($listener)) {
            $listener = $this->container->make($listener);
        }

        // Object with handle() → wrap in closure.
        if (is_object($listener) && !is_callable($listener) && method_exists($listener, 'handle')) {
            return fn (DomainEvent $event) => $listener->handle($event);
        }

        if (!is_callable($listener)) {
            throw new \InvalidArgumentException(
                'Listener must be callable, a class-string, or an object with a handle() method.'
            );
        }

        return $listener;
    }

    private function reportListenerFailure(DomainEvent $event, \Throwable $exception): void
    {
        $logger = $this->logger;

        if ($logger === null && $this->container->bound(LoggerInterface::class)) {
            $resolved = $this->container->make(LoggerInterface::class);
            if ($resolved instanceof LoggerInterface) {
                $logger = $resolved;
            }
        }

        $logger?->error('SyncEventBus: listener threw an exception during dispatch.', [
            'event'      => get_class($event),
            'event_name' => $event::eventName(),
            'event_id'   => $event->eventId(),
            'error'      => $exception->getMessage(),
        ]);
    }
}
