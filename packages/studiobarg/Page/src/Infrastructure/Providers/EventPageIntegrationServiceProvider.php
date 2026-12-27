<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Providers;

use Eventing\Contracts\EventRegistrarInterface;
use Eventing\EventBus\SyncEventBus;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Page\Application\IntegrationEvents\PageCreatedIntegration;
use Studiobarg\Page\Application\IntegrationEvents\PageDeletedIntegration;
use Studiobarg\Page\Application\IntegrationEvents\PageUpdatedIntegration;
use Studiobarg\Page\Application\Listeners\HandlePageCreatedSeo;
use Studiobarg\Page\Application\Listeners\HandlePageDeletedSeo;
use Studiobarg\Page\Application\Listeners\HandlePageUpdatedSeo;

final class EventPageIntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(SyncEventBus $bus, EventRegistrarInterface $registrar): void
    {
        $registrar->register(PageCreatedIntegration::eventName(), PageCreatedIntegration::eventVersion(), PageCreatedIntegration::class);
        $registrar->register(PageUpdatedIntegration::eventName(), PageUpdatedIntegration::eventVersion(), PageUpdatedIntegration::class);
        $registrar->register(PageDeletedIntegration::eventName(), PageDeletedIntegration::eventVersion(), PageDeletedIntegration::class);

        if (class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class)) {
            $bus->subscribe(PageCreatedIntegration::class, HandlePageCreatedSeo::class);
            $bus->subscribe(PageUpdatedIntegration::class, HandlePageUpdatedSeo::class);
            $bus->subscribe(PageDeletedIntegration::class, HandlePageDeletedSeo::class);
        }
    }
}
