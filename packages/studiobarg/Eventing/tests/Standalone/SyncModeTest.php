<?php

declare(strict_types=1);

namespace Eventing\Tests\Standalone;

use Eventing\Contracts\EventBusInterface;
use Eventing\EventBus\SyncEventBus;
use Eventing\Support\BaseDomainEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class SyncModeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (is_dir(base_path('modules/studiobarg'))) {
            self::markTestSkipped('Isolated package fixture only.');
        }
    }

    public function test_default_bus_does_not_require_outbox_tables_or_jobs(): void
    {
        self::assertSame('sync', config('eventing.driver'));
        self::assertFalse(Schema::hasTable('outbox_records'));
        self::assertArrayNotHasKey('outbox:publish', Artisan::all());
        foreach (app(Schedule::class)->events() as $event) {
            self::assertStringNotContainsString('outbox:publish', (string) $event->command);
        }
        $bus = app(EventBusInterface::class);
        self::assertInstanceOf(SyncEventBus::class, $bus);
        self::assertSame($bus, app(EventBusInterface::class));
        $event = new SyncFixtureEvent();
        $seen = [];
        $bus->subscribe(SyncFixtureEvent::class, static function ($event) use (&$seen): void {
            $seen[] = $event;
        });
        $bus->publish($event);
        self::assertSame([$event], $seen);
    }
}

final class SyncFixtureEvent extends BaseDomainEvent
{
    public static function eventName(): string { return 'fixture.sync'; }
    public static function eventVersion(): int { return 1; }
    public function toPayload(): array { return []; }
    public static function fromPayload(array $payload): static { return new static(); }
}
