<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Standalone;

use Eventing\EventBus\SyncEventBus;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Queue;
use Studiobarg\Notification\Application\Commands\SendNotificationCommand;
use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Studiobarg\Notification\Application\Handlers\ProcessNotificationDeliveryHandler;
use Studiobarg\Notification\Application\Handlers\SendNotificationHandler;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationCreatedIntegration;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Infrastructure\Events\EventingNotificationEventPublisher;
use Studiobarg\Notification\Infrastructure\Jobs\SendNotificationJob;

final class EventingCompatibilityTest extends TestCase
{
    public function createApplication(): Application
    {
        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'array');
            $config->set('notification.integrations.eventing', true);
            $config->set('eventing.schedule_enabled', false);
        });
        $app->make(Kernel::class)->bootstrap();
        return $app;
    }

    public function test_real_eventing_outbox_bridge_keeps_legacy_queue_and_integrations(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Queue::fake();
        self::assertInstanceOf(EventingNotificationEventPublisher::class, app(NotificationEventPublisherInterface::class));
        self::assertSame(1, app(SyncEventBus::class)->listenerCount(NotificationCreatedIntegration::class));
        [$id] = app(SendNotificationHandler::class)->handle(new SendNotificationCommand('123', 'Title', 'Body', ['database']));
        Queue::assertPushed(SendNotificationJob::class, 1);
        app(ProcessNotificationDeliveryHandler::class)->handle($id);
        self::assertTrue(app(NotificationRepositoryInterface::class)->findById($id)->getStatus()->isSent());
    }
}
