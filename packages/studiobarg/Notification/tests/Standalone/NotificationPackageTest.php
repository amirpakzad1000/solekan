<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Standalone;

use App\Models\User;
use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Studiobarg\Notification\Application\Commands\SendNotificationCommand;
use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Studiobarg\Notification\Application\Handlers\ProcessNotificationDeliveryHandler;
use Studiobarg\Notification\Application\Handlers\SendNotificationHandler;
use Studiobarg\Notification\Application\Listeners\SendCommentNotificationListener;
use Studiobarg\Notification\Application\Listeners\SendFormSubmissionNotificationListener;
use Studiobarg\Notification\Domain\Contracts\RecipientResolverInterface;
use Studiobarg\Notification\Domain\Entities\NotificationTemplate;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TemplateRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Infrastructure\Events\LaravelNotificationEventPublisher;
use Studiobarg\Notification\Infrastructure\Jobs\SendNotificationJob;
use Studiobarg\Notification\Infrastructure\Mail\NotificationMail;
use Studiobarg\Notification\Infrastructure\Models\NotificationMessageModel;
use Studiobarg\Notification\Infrastructure\Services\RayganSmsService;
use Studiobarg\Notification\Infrastructure\Services\TrezSmsService;
use Studiobarg\Notification\Providers\NotificationServiceProvider;

final class NotificationPackageTest extends TestCase
{
    private bool $routes = false;

    public function createApplication(): Application
    {
        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'file');
            $config->set('cache.stores.file.path', storage_path('framework/cache/notification-fixture-' . uniqid()));
            $config->set('session.driver', 'array');
            $config->set('queue.default', 'sync');
            $config->set('notification.routes', ['admin' => $this->routes, 'api' => $this->routes, 'webhooks' => $this->routes]);
            $config->set('notification.admin_prefix', 'manage');
            $config->set('notification.webhook_tokens.kavenegar', str_repeat('x', 32));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    private function migrate(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    }

    public function test_install_is_independent_and_endpoints_are_opt_in(): void
    {
        $installed = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn ($p) => str_starts_with($p, 'studiobarg/')));
        self::assertSame(['studiobarg/notification'], $installed);
        self::assertCount(1, $this->app->getProviders(NotificationServiceProvider::class));
        self::assertInstanceOf(LaravelNotificationEventPublisher::class, app(NotificationEventPublisherInterface::class));
        self::assertFalse(Route::has('admin.notifications.index'));
        self::assertFalse(Route::has('api.notifications.index'));
        self::assertFalse(Route::has('notifications.tracking.click'));
        self::assertFalse(Route::has('api.notifications.webhooks.delivery'));
        Mail::fake();
        config(['comments.notifications.enabled' => true, 'form.admin_email' => 'admin@example.test']);
        app(SendCommentNotificationListener::class)->handle((object) ['commentId' => 'unused']);
        app(SendFormSubmissionNotificationListener::class)->handle((object) ['submissionId' => 'unused']);
        Mail::assertNothingSent();
    }

    public function test_native_events_enqueue_exactly_once_and_delivery_works_without_siblings(): void
    {
        $this->migrate();
        Queue::fake();
        Mail::fake();
        $user = User::factory()->create();
        $handler = app(SendNotificationHandler::class);
        $repo = app(NotificationRepositoryInterface::class);
        $ids = $handler->handle(new SendNotificationCommand((string) $user->id, 'Test', 'Visit https://example.test', ['database','email','email'], email: $user->email));

        self::assertCount(2, $ids);
        Queue::assertPushed(SendNotificationJob::class, 2);
        foreach ($ids as $id) {
            app(ProcessNotificationDeliveryHandler::class)->handle($id);
            self::assertTrue($repo->findById($id)->getStatus()->isSent());
            self::assertNull($repo->findById($id)->getTrackingCode());
            app(ProcessNotificationDeliveryHandler::class)->handle($id);
        }
        Mail::assertSent(NotificationMail::class, 1);
        Mail::assertSent(NotificationMail::class, fn ($mail) => $mail->hasTo($user->email) && $mail->openPixelHtml === null);
    }

    public function test_transactions_and_template_cache_invalidation(): void
    {
        $this->migrate();
        Queue::fake();
        $handler = app(SendNotificationHandler::class);
        DB::beginTransaction();
        $handler->handle(new SendNotificationCommand('123', 'Rollback', 'Body', ['database']));
        DB::rollBack();
        Queue::assertNothingPushed();
        self::assertSame(0, NotificationMessageModel::count());

        $repo = app(TemplateRepositoryInterface::class);
        $template = NotificationTemplate::create('d2c75152-cbef-489a-babd-7d559c9fc1a6', 'welcome', NotificationChannel::database(), 'Hi {{ name }}');
        $repo->save($template);
        DB::enableQueryLog();
        DB::flushQueryLog();
        self::assertSame('welcome', $repo->findActiveByCode('welcome')->getCode());
        self::assertCount(1, DB::getQueryLog());
        self::assertSame('welcome', $repo->findActiveByCode('welcome')->getCode());
        self::assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();

        $template->rename('renamed');
        $repo->save($template);
        self::assertNull($repo->findActiveByCode('welcome'));
        self::assertSame('renamed', $repo->findActiveByCode('renamed')->getCode());
        DB::beginTransaction();
        $template->deactivate();
        $repo->save($template);
        self::assertNull($repo->findActiveByCode('renamed'));
        DB::rollBack();
        self::assertNotNull($repo->findActiveByCode('renamed'));
        $repo->delete($template->getId());
        self::assertNull($repo->findActiveByCode('renamed'));
    }

    public function test_admin_gate_routes_integer_recipient_and_api_ownership(): void
    {
        $this->routes = true;
        $this->refreshApplication();
        $this->migrate();
        Gate::define('manage notifications', fn (User $u) => $u->email === 'admin@example.test');
        $this->getJson(route('admin.notifications.index'))->assertUnauthorized();
        $this->getJson(route('api.notifications.index'))->assertUnauthorized();
        $regular = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['email' => 'admin@example.test']);
        $this->actingAs($regular)->get(route('admin.notifications.index'))->assertForbidden();
        self::assertSame($regular->email, app(RecipientResolverInterface::class)->resolve((string) $regular->id)->getEmail());
        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk();
        $this->get(route('admin.notifications.create'))->assertOk()->assertSee($regular->email);
        $this->get(route('admin.notifications.templates.create'))->assertOk();
        $this->post(route('admin.notifications.templates.store'), [
            'code' => 'welcome', 'channel' => 'database', 'body_template' => 'Hi', 'title_template' => 'Hello', 'is_active' => 1,
        ])->assertRedirect(route('admin.notifications.templates.index'));
        $this->get(route('admin.notifications.templates.index'))->assertOk()->assertSee('welcome');

        $this->post(route('admin.notifications.store'), [
            'recipient_id' => (string) $regular->id, 'title' => 'Hello', 'body' => 'Body', 'channels' => ['database'],
        ])->assertRedirect(route('admin.notifications.index'));
        $message = NotificationMessageModel::firstOrFail();
        self::assertSame('sent', $message->status);
        self::assertSame((string) $regular->id, $message->recipient_id);
        $this->get(route('admin.notifications.show', $message->id))->assertOk();

        $this->actingAs($other)->getJson(route('api.notifications.show', $message->id))->assertNotFound();
        $this->postJson(route('api.notifications.read', $message->id))->assertNotFound();
        $this->deleteJson(route('api.notifications.destroy', $message->id))->assertNotFound();
        $this->actingAs($regular)->getJson(route('api.notifications.unread-count'))->assertOk()->assertJson(['unread_count' => 1]);
        $this->postJson(route('api.notifications.read-all'))->assertOk()->assertJson(['marked' => 1]);
        $this->getJson(route('api.notifications.unread-count'))->assertOk()->assertJson(['unread_count' => 0]);
        $this->putJson(route('api.notifications.settings.update'), ['channel_preferences' => ['email' => false]])->assertOk();
        try {
            app(SendNotificationHandler::class)->handle(new SendNotificationCommand((string) $regular->id, 'Title', 'Body', ['database','email'], email: $regular->email));
            self::fail('Disabled channel accepted.');
        } catch (\Studiobarg\Notification\Domain\Exceptions\ChannelDisabledException) {
            self::assertSame(1, NotificationMessageModel::count());
        }
    }

    public function test_webhooks_require_per_provider_secret_and_sms_disabled_is_not_success(): void
    {
        $this->routes = true;
        $this->refreshApplication();
        $this->migrate();
        $url = route('api.notifications.webhooks.delivery', 'kavenegar');
        $this->postJson($url, ['messageid' => 'unknown'])->assertUnauthorized();
        $this->withToken('wrong')->postJson($url, ['messageid' => 'unknown'])->assertUnauthorized();
        $this->withToken(str_repeat('x', 32))->postJson($url, ['messageid' => 'unknown'])->assertNotFound();
        config(['notification.sms.enabled' => false, 'notification.sms.simulate' => false]);
        self::assertFalse((new RayganSmsService())->send('9123456789', 'test'));
        self::assertFalse((new TrezSmsService())->send('9123456789', 'test'));
    }
}
