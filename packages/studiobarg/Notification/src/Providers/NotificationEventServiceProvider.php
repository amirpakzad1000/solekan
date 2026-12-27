<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Providers;

use Eventing\Contracts\EventRegistrarInterface;
use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Foundation\Application;
use Studiobarg\Notification\Domain\Events\NotificationCreated;
use Eventing\EventBus\SyncEventBus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationCreatedIntegration;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationFailedIntegration;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationReadIntegration;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationSentIntegration;
use Studiobarg\Notification\Application\Listeners\InvalidateTemplateCacheListener;
use Studiobarg\Notification\Application\Listeners\QueueNotificationOnCreated;
use Studiobarg\Notification\Application\Listeners\SendCommentNotificationListener;
use Studiobarg\Notification\Application\Listeners\SendFormSubmissionNotificationListener;
use Studiobarg\Notification\Application\Listeners\SendOtpSmsListener;
use Studiobarg\Notification\Application\Listeners\SendPasswordChangedNotificationListener;
use Studiobarg\Notification\Application\Listeners\SendWelcomeEmailListener;
use Studiobarg\Notification\Domain\Events\TemplateCreated;
use Studiobarg\Notification\Domain\Events\TemplateDeleted;
use Studiobarg\Notification\Domain\Events\TemplateUpdated;

final class NotificationEventServiceProvider extends ServiceProvider
{
    public static function usesEventing(Application $app): bool
    {
        return (bool) config('notification.integrations.eventing', false)
            && $app->bound(EventBusInterface::class)
            && $app->bound(EventRegistrarInterface::class)
            && $app->bound(SyncEventBus::class);
    }

    public function boot(): void
    {
        // 1. Integration Events (Eventing Package Integration)
        if (self::usesEventing($this->app)) {
            $registrar = $this->app->make(EventRegistrarInterface::class);
            $bus = $this->app->make(SyncEventBus::class);

            $registrar->register(
                NotificationCreatedIntegration::eventName(),
                NotificationCreatedIntegration::eventVersion(),
                NotificationCreatedIntegration::class
            );
            $registrar->register(
                NotificationSentIntegration::eventName(),
                NotificationSentIntegration::eventVersion(),
                NotificationSentIntegration::class
            );
            $registrar->register(
                NotificationFailedIntegration::eventName(),
                NotificationFailedIntegration::eventVersion(),
                NotificationFailedIntegration::class
            );
            $registrar->register(
                NotificationReadIntegration::eventName(),
                NotificationReadIntegration::eventVersion(),
                NotificationReadIntegration::class
            );

            $bus->subscribe(NotificationCreatedIntegration::class, QueueNotificationOnCreated::class);
        } else {
            Event::listen(NotificationCreated::class, QueueNotificationOnCreated::class);
        }

        // 2. Cross-Module Domain Event Listeners (Decoupled with class_exists guards)
        $crossModuleEvents = [
            'Studiobarg\Comments\Domain\Events\CommentCreated' => SendCommentNotificationListener::class,
            'Studiobarg\Comments\Domain\Events\CommentApproved' => SendCommentNotificationListener::class,
            'Studiobarg\Form\Domain\Events\FormSubmitted' => SendFormSubmissionNotificationListener::class,
            'Studiobarg\User\Domain\Events\UserRegistered' => SendWelcomeEmailListener::class,
            'Studiobarg\User\Domain\Events\OtpRequested' => SendOtpSmsListener::class,
            'Studiobarg\User\Domain\Events\PasswordChanged' => SendPasswordChangedNotificationListener::class,
        ];

        foreach ($crossModuleEvents as $eventClass => $listenerClass) {
            if (class_exists($eventClass)) {
                Event::listen($eventClass, $listenerClass);
            }
        }

        // 3. Template Lifecycle Domain Events (Surgical Cache Invalidation)
        Event::listen(TemplateCreated::class, InvalidateTemplateCacheListener::class);
        Event::listen(TemplateUpdated::class, InvalidateTemplateCacheListener::class);
        Event::listen(TemplateDeleted::class, InvalidateTemplateCacheListener::class);
    }
}
