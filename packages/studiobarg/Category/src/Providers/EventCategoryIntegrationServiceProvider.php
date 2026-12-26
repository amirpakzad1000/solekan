<?php

declare(strict_types=1);

namespace Studiobarg\Category\Providers;

use Eventing\Contracts\EventRegistrarInterface;
use Eventing\EventBus\SyncEventBus;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Category\Application\IntegrationEvents\CategoryCreatedIntegration;
use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Application\IntegrationEvents\CategoryUpdatedIntegration;
use Studiobarg\Category\Application\Listeners\HandleCategoryCreatedSeo;
use Studiobarg\Category\Application\Listeners\HandleCategoryCreatedSlug;
use Studiobarg\Category\Application\Listeners\HandleCategoryDeletedMedia;
use Studiobarg\Category\Application\Listeners\HandleCategoryDeletedSeo;
use Studiobarg\Category\Application\Listeners\HandleCategoryDeletedSlug;
use Studiobarg\Category\Application\Listeners\HandleCategoryUpdatedSeo;
use Studiobarg\Category\Application\Listeners\HandleCategoryUpdatedSlug;
use Studiobarg\Category\Application\Listeners\SyncCategoryCacheOnCreated;
use Studiobarg\Category\Application\Listeners\SyncCategoryCacheOnDeleted;
use Studiobarg\Category\Application\Listeners\SyncCategoryCacheOnUpdated;
use Studiobarg\Category\Application\Listeners\SyncCategoryTranslationOnCreated;
use Studiobarg\Category\Application\Listeners\SyncCategoryTranslationOnDeleted;
use Studiobarg\Category\Application\Listeners\SyncCategoryTranslationOnUpdated;

final class EventCategoryIntegrationServiceProvider extends ServiceProvider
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
            || !$this->app->bound(SyncEventBus::class)
        ) {
            return;
        }

        /** @var EventRegistrarInterface $registrar */
        $registrar = $this->app->make(EventRegistrarInterface::class);
        $registrar->register('category.created.integration', 1, CategoryCreatedIntegration::class);
        $registrar->register('category.updated.integration', 1, CategoryUpdatedIntegration::class);
        $registrar->register('category.deleted.integration', 1, CategoryDeletedIntegration::class);

        /** @var SyncEventBus $bus */
        $bus = $this->app->make(SyncEventBus::class);

        $bus->subscribe(CategoryCreatedIntegration::class, SyncCategoryTranslationOnCreated::class);
        $bus->subscribe(CategoryCreatedIntegration::class, SyncCategoryCacheOnCreated::class);
        $bus->subscribe(CategoryCreatedIntegration::class, HandleCategoryCreatedSlug::class);
        $bus->subscribe(CategoryCreatedIntegration::class, HandleCategoryCreatedSeo::class);

        $bus->subscribe(CategoryUpdatedIntegration::class, SyncCategoryTranslationOnUpdated::class);
        $bus->subscribe(CategoryUpdatedIntegration::class, SyncCategoryCacheOnUpdated::class);
        $bus->subscribe(CategoryUpdatedIntegration::class, HandleCategoryUpdatedSlug::class);
        $bus->subscribe(CategoryUpdatedIntegration::class, HandleCategoryUpdatedSeo::class);

        $bus->subscribe(CategoryDeletedIntegration::class, SyncCategoryTranslationOnDeleted::class);
        $bus->subscribe(CategoryDeletedIntegration::class, SyncCategoryCacheOnDeleted::class);
        $bus->subscribe(CategoryDeletedIntegration::class, HandleCategoryDeletedSlug::class);
        $bus->subscribe(CategoryDeletedIntegration::class, HandleCategoryDeletedSeo::class);
        $bus->subscribe(CategoryDeletedIntegration::class, HandleCategoryDeletedMedia::class);
    }
}
