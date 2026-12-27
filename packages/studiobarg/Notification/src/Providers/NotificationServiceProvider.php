<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Providers;

use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;
use Studiobarg\Notification\Application\Contracts\NotificationDispatcherInterface;
use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Studiobarg\Notification\Infrastructure\Events\LaravelNotificationEventPublisher;
use Studiobarg\Notification\Infrastructure\Events\EventingNotificationEventPublisher;
use Studiobarg\Notification\Application\Contracts\TrackingBurstProtectorInterface;
use Studiobarg\Notification\Application\Repositories\NotificationReadModelInterface;
use Studiobarg\Notification\Application\Services\TemplateCompilerService;
use Studiobarg\Notification\Domain\Contracts\NotificationChannelResolverInterface;
use Studiobarg\Notification\Domain\Contracts\RecipientResolverInterface;
use Studiobarg\Notification\Domain\Contracts\SmsServiceInterface;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderResolverInterface;
use Studiobarg\Notification\Domain\Repositories\NotificationLogRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\NotificationSettingRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TemplateCacheRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TemplateRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TrackingRepositoryInterface;
use Studiobarg\Notification\Domain\Services\NotificationTrackerService;
use Studiobarg\Notification\Domain\Services\TemplateCompilerInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Infrastructure\Channels\DatabaseChannel;
use Studiobarg\Notification\Infrastructure\Channels\EmailChannel;
use Studiobarg\Notification\Infrastructure\Channels\NotificationChannelResolver;
use Studiobarg\Notification\Infrastructure\Channels\RayganSmsChannel;
use Studiobarg\Notification\Infrastructure\Channels\SmsChannel;
use Studiobarg\Notification\Infrastructure\Dispatchers\QueuedNotificationDispatcher;
use Studiobarg\Notification\Infrastructure\Persistence\CachedTemplateRepository;
use Studiobarg\Notification\Infrastructure\Persistence\EloquentNotificationLogRepository;
use Studiobarg\Notification\Infrastructure\Persistence\EloquentNotificationReadModel;
use Studiobarg\Notification\Infrastructure\Persistence\EloquentNotificationRepository;
use Studiobarg\Notification\Infrastructure\Persistence\EloquentNotificationSettingRepository;
use Studiobarg\Notification\Infrastructure\Persistence\EloquentTemplateRepository;
use Studiobarg\Notification\Infrastructure\Persistence\EloquentTrackingRepository;
use Studiobarg\Notification\Infrastructure\Services\CacheTrackingBurstProtector;
use Studiobarg\Notification\Infrastructure\Services\ConfigAuthenticatableRecipientResolver;
use Studiobarg\Notification\Infrastructure\Services\RayganSmsService;
use Studiobarg\Notification\Infrastructure\Services\TrezSmsService;
use Studiobarg\Notification\Infrastructure\Sidebar\NotificationSidebarMenuProvider;
use Studiobarg\Notification\Infrastructure\Webhooks\KavenegarWebhookStrategy;
use Studiobarg\Notification\Infrastructure\Webhooks\MailgunWebhookStrategy;
use Studiobarg\Notification\Infrastructure\Webhooks\WebhookProviderResolver;

final class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! $this->app->configurationIsCached()) {
            $defaults = require __DIR__ . '/../Infrastructure/Config/notification.php';
            $host = $this->app['config']->get('notification', []);
            foreach (['routes', 'integrations', 'tracking', 'cache', 'queue', 'sms', 'webhook_tokens'] as $key) {
                if (isset($host[$key]) && is_array($host[$key])) {
                    $host[$key] = array_replace_recursive($defaults[$key], $host[$key]);
                }
            }
            $this->app['config']->set('notification', array_replace($defaults, $host));
        }

        $this->app->bind(
            NotificationRepositoryInterface::class,
            EloquentNotificationRepository::class
        );

        $this->app->bind(
            NotificationSettingRepositoryInterface::class,
            EloquentNotificationSettingRepository::class
        );

        $this->app->singleton(EloquentTemplateRepository::class);

        $this->app->singleton(CachedTemplateRepository::class, function ($app) {
            return new CachedTemplateRepository(
                inner: $app->make(EloquentTemplateRepository::class),
                cache: $app->make(\Illuminate\Contracts\Cache\Repository::class),
                logger: $app->make(\Psr\Log\LoggerInterface::class),
            );
        });

        $this->app->bind(
            TemplateRepositoryInterface::class,
            CachedTemplateRepository::class
        );

        $this->app->bind(
            TemplateCacheRepositoryInterface::class,
            CachedTemplateRepository::class
        );

        $this->app->bind(
            NotificationLogRepositoryInterface::class,
            EloquentNotificationLogRepository::class
        );

        $this->app->bind(
            TrackingRepositoryInterface::class,
            EloquentTrackingRepository::class
        );

        $this->app->bindIf(
            RecipientResolverInterface::class,
            ConfigAuthenticatableRecipientResolver::class
        );

        $this->app->singleton(TemplateCompilerService::class);
        $this->app->bind(TemplateCompilerInterface::class, TemplateCompilerService::class);
        $this->app->alias(TemplateCompilerService::class, \Studiobarg\Notification\Domain\Services\TemplateCompilerService::class);

        $this->app->singleton(NotificationTrackerService::class, static function ($app) {
            $config = $app->make('config')->get('notification.tracking', []);

            return new NotificationTrackerService(
                baseUrl: (string) ($config['base_url'] ?? $app->make('config')->get('app.url', '')),
                linkPath: (string) ($config['link_path'] ?? '/t'),
                pixelPath: (string) ($config['pixel_path'] ?? '/p'),
                codeLength: (int) ($config['code_length'] ?? 32),
            );
        });

        $this->app->singleton(TrackingBurstProtectorInterface::class, function ($app) {
            $config = $app->make('config')->get('notification.tracking.rate_limit', []);

            return new CacheTrackingBurstProtector(
                limiter: $app->make(RateLimiter::class),
                maxAttempts: (int) ($config['max_attempts'] ?? CacheTrackingBurstProtector::DEFAULT_MAX_ATTEMPTS),
                decaySeconds: (int) ($config['decay_seconds'] ?? CacheTrackingBurstProtector::DEFAULT_DECAY_SECONDS),
                logger: $app->make(LoggerInterface::class),
            );
        });
        $this->app->alias(TrackingBurstProtectorInterface::class, CacheTrackingBurstProtector::class);

        $this->app->bind(
            NotificationReadModelInterface::class,
            EloquentNotificationReadModel::class
        );

        $this->app->bindIf(NotificationEventPublisherInterface::class, function ($app) {
            return $app->make(NotificationEventServiceProvider::usesEventing($app)
                ? EventingNotificationEventPublisher::class
                : LaravelNotificationEventPublisher::class);
        });

        $this->app->bind(
            NotificationDispatcherInterface::class,
            QueuedNotificationDispatcher::class
        );

        $this->app->tag([
            DatabaseChannel::class,
            EmailChannel::class,
            SmsChannel::class,
        ], 'notification.channels');

        $this->app->singleton(NotificationChannelResolverInterface::class, function ($app) {
            return new NotificationChannelResolver($app->tagged('notification.channels'));
        });

        $this->app->tag([
            KavenegarWebhookStrategy::class,
            MailgunWebhookStrategy::class,
        ], 'notification.webhook_providers');

        $this->app->singleton(WebhookProviderResolverInterface::class, function ($app) {
            return new WebhookProviderResolver(
                container: $app,
                providers: $app->tagged('notification.webhook_providers'),
                logger: $app->make(LoggerInterface::class),
            );
        });
        $this->app->alias(WebhookProviderResolverInterface::class, WebhookProviderResolver::class);

        // SMS Infrastructure Centralization (Configured via notification.sms with fallback to sms.*)
        $this->app->singletonIf(SmsServiceInterface::class, function () {
            $provider = config('notification.sms.provider') ?: config('sms.provider', config('sms.default', 'raygansms'));
            return match ($provider) {
                'trez' => new TrezSmsService(),
                default => new RayganSmsService(),
            };
        });

        $this->app->singleton(RayganSmsChannel::class, function ($app) {
            return new RayganSmsChannel($app->make(SmsServiceInterface::class));
        });

        $this->app->register(NotificationEventServiceProvider::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        foreach (['api', 'admin', 'tracking', 'webhooks'] as $group) {
            if (config("notification.routes.{$group}", false)) {
                $this->loadRoutesFrom(__DIR__ . "/../Presentation/Routes/{$group}.php");
            }
        }
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/Views', 'Notification');
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/Views', 'notification');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/Lang', 'notification');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/Lang', 'Notification');

        Notification::extend('sms', fn ($app) => new RayganSmsChannel(
            $app->make(SmsServiceInterface::class)
        ));

        // Publishable Assets for Standalone Portability
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../Infrastructure/Config/notification.php' => config_path('notification.php'),
            ], 'notification-config');

            $this->publishes([
                __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
            ], 'notification-migrations');

            $this->publishes([
                __DIR__ . '/../Presentation/Resources/Views' => resource_path('views/vendor/notification'),
            ], 'notification-views');

            $this->publishes([
                __DIR__ . '/../Presentation/Resources/Lang' => lang_path('vendor/notification'),
            ], 'notification-translations');
        }

        // Register custom channels defined in config (OCP)
        $customChannels = (array) config('notification.custom_channels', []);
        if ($customChannels !== []) {
            $resolver = $this->app->make(NotificationChannelResolverInterface::class);
            foreach ($customChannels as $channelName => $channelClass) {
                if (is_string($channelClass) && class_exists($channelClass)) {
                    NotificationChannel::registerCustomChannel((string) $channelName);
                    $resolver->register($this->app->make($channelClass));
                }
            }
        }

        // Optional Sidebar Menu Integration
        if (config('notification.routes.admin', false) && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)) {
            $sidebarProvider = new NotificationSidebarMenuProvider();
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                $sidebarProvider->getMenuItem()
            );
        }
    }
}
