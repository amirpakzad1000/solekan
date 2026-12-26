<?php

declare(strict_types=1);

namespace Eventing\Tests\Standalone;

use Eventing\Contracts\EventBusInterface;
use Eventing\Contracts\EventRegistrarInterface;
use Eventing\EventBus\OutboxEventBus;
use Eventing\Outbox\OutboxRecord;
use Eventing\Support\BaseDomainEvent;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DeferredOutboxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (is_dir(base_path('modules/studiobarg'))) {
            self::markTestSkipped('Isolated package fixture only.');
        }
    }

    public function test_deferred_outbox_is_transactional_and_explicitly_drained(): void
    {
        self::assertFalse(config('eventing.dispatch_immediately'));
        $bus = app(EventBusInterface::class);
        self::assertInstanceOf(OutboxEventBus::class, $bus);
        app(EventRegistrarInterface::class)->register('fixture.deferred', 1, DeferredFixtureEvent::class);
        $seen = [];
        $bus->subscribe(DeferredFixtureEvent::class, static function ($event) use (&$seen): void {
            $seen[] = $event;
        });

        DB::beginTransaction();
        try {
            $bus->publish(new DeferredFixtureEvent());
            self::assertSame(1, OutboxRecord::query()->count());
        } finally {
            DB::rollBack();
        }
        self::assertSame(0, OutboxRecord::query()->count());
        $bus->publish(new DeferredFixtureEvent());
        self::assertSame('pending', OutboxRecord::query()->firstOrFail()->status);
        self::assertSame([], $seen);
        self::assertSame(0, Artisan::call('outbox:publish'));
        self::assertCount(1, $seen);
        self::assertSame('published', OutboxRecord::query()->firstOrFail()->status);
    }
}

final class DeferredFixtureEvent extends BaseDomainEvent
{
    public static function eventName(): string { return 'fixture.deferred'; }
    public static function eventVersion(): int { return 1; }
    public function toPayload(): array { return []; }
    public static function fromPayload(array $payload): static { return new static(); }
}
