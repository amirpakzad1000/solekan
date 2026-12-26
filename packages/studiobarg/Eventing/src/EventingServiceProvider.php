<?php

declare(strict_types=1);

namespace Eventing;

use Eventing\Console\OutboxEnqueueCommand;
use Eventing\Console\PublishOutboxCommand;
use Eventing\Contracts\DeadLetterRepositoryInterface;
use Eventing\Contracts\EventBusInterface;
use Eventing\Contracts\EventRegistrarInterface;
use Eventing\Contracts\IdempotencyRepositoryInterface;
use Eventing\DeadLetter\DeadLetterRepository;
use Eventing\EventBus\OutboxEventBus;
use Eventing\EventBus\SyncEventBus;
use Eventing\Idempotency\IdempotencyRepository;
use Eventing\Outbox\Contracts\OutboxRepository;
use Eventing\Outbox\OutboxPublisher;
use Eventing\Outbox\OutboxRecordRepository;
use Eventing\Serialization\EventSerializer;
use Eventing\Serialization\EventTypeRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Core package provider.
 *
 * Does NOT import any application-level event classes.
 * Each application module registers its own events via EventRegistrarInterface
 * in its own ServiceProvider::boot():
 *
 *   $registrar = $this->app->make(EventRegistrarInterface::class);
 *   $registrar->register('order.created', 1, OrderCreatedIntegrationEvent::class);
 */
final class EventingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/Config/eventing.php', 'eventing');

        // -----------------------------------------------------------------
        // Event type registry (serialization / deserialization lookup)
        // -----------------------------------------------------------------
        $this->app->singleton(EventTypeRegistry::class);

        // Expose via EventRegistrarInterface so modules don't need to
        // import the concrete registry class.
        $this->app->alias(EventTypeRegistry::class, EventRegistrarInterface::class);

        // -----------------------------------------------------------------
        // Serialization
        // -----------------------------------------------------------------
        $this->app->singleton(EventSerializer::class);

        // -----------------------------------------------------------------
        // Repositories
        // -----------------------------------------------------------------
        $this->app->singleton(OutboxRepository::class, OutboxRecordRepository::class);
        $this->app->singleton(DeadLetterRepositoryInterface::class, DeadLetterRepository::class);
        $this->app->singleton(IdempotencyRepositoryInterface::class, IdempotencyRepository::class);

        // -----------------------------------------------------------------
        // Event buses
        // -----------------------------------------------------------------
        $this->app->singleton(SyncEventBus::class);

        $this->app->singleton(OutboxPublisher::class);

        $this->app->singleton(EventBusInterface::class, function ($app): EventBusInterface {
            return match ($this->driver()) {
                'sync' => $app->make(SyncEventBus::class),
                'outbox' => new OutboxEventBus(
                    repository: $app->make(OutboxRepository::class),
                    serializer: $app->make(EventSerializer::class),
                    syncBus:    $app->make(SyncEventBus::class),
                    publisher:  $app->make(OutboxPublisher::class),
                ),
            };
        });
    }

    private function driver(): string
    {
        $driver = config('eventing.driver', 'sync');
        if (!in_array($driver, ['sync', 'outbox'], true)) {
            throw new \InvalidArgumentException('Eventing driver must be sync or outbox.');
        }

        return $driver;
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/Config/eventing.php' => config_path('eventing.php'),
        ], 'eventing-config');

        if ($this->driver() !== 'outbox') {
            return;
        }

        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                OutboxEnqueueCommand::class,
                PublishOutboxCommand::class,
            ]);
        }

        if (config('eventing.schedule_enabled', false)) {
            $this->app->booted(function (): void {
                $schedule = $this->app->make(Schedule::class);
                $schedule->command('outbox:publish')
                    ->everyMinute()
                    ->withoutOverlapping()
                    ->runInBackground()
                    ->name('eventing:publish-outbox');
            });
        }
    }
}
