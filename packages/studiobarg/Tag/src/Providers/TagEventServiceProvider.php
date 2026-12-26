<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Providers;

use Eventing\Contracts\EventRegistrarInterface;
use Eventing\EventBus\SyncEventBus;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Tag\Application\IntegrationEvents\TagCreatedIntegration;
use Studiobarg\Tag\Application\IntegrationEvents\TagDeletedIntegration;
use Studiobarg\Tag\Application\IntegrationEvents\TagUpdatedIntegration;
use Studiobarg\Tag\Application\Listeners\HandleTagCreatedSeo;
use Studiobarg\Tag\Application\Listeners\HandleTagDeletedSeo;
use Studiobarg\Tag\Application\Listeners\HandleTagUpdatedSeo;

final class TagEventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (
            !interface_exists(EventRegistrarInterface::class)
            || !class_exists(SyncEventBus::class)
            || !$this->app->bound(EventRegistrarInterface::class)
        ) {
            return;
        }

        /** @var EventRegistrarInterface $registrar */
        $registrar = $this->app->make(EventRegistrarInterface::class);
        $registrar->register(TagCreatedIntegration::eventName(), TagCreatedIntegration::eventVersion(), TagCreatedIntegration::class);
        $registrar->register(TagUpdatedIntegration::eventName(), TagUpdatedIntegration::eventVersion(), TagUpdatedIntegration::class);
        $registrar->register(TagDeletedIntegration::eventName(), TagDeletedIntegration::eventVersion(), TagDeletedIntegration::class);

        if (
            class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class)
            && $this->app->bound(SyncEventBus::class)
        ) {
            /** @var SyncEventBus $bus */
            $bus = $this->app->make(SyncEventBus::class);
            $bus->subscribe(TagCreatedIntegration::class, HandleTagCreatedSeo::class);
            $bus->subscribe(TagUpdatedIntegration::class, HandleTagUpdatedSeo::class);
            $bus->subscribe(TagDeletedIntegration::class, HandleTagDeletedSeo::class);
        }
    }
}
