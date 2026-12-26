<?php

declare(strict_types=1);

namespace Studiobarg\Category\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider;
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
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Events\CategoryUpdated;

final class EventCategoryServiceProvider extends EventServiceProvider
{
    /** @var array<class-string, list<class-string>> */
    protected $listen = [
        CategoryCreated::class => [
            SyncCategoryCacheOnCreated::class,
            HandleCategoryCreatedSlug::class,
            HandleCategoryCreatedSeo::class,
        ],
        CategoryUpdated::class => [
            SyncCategoryCacheOnUpdated::class,
            HandleCategoryUpdatedSlug::class,
            HandleCategoryUpdatedSeo::class,
        ],
        CategoryDeleted::class => [
            SyncCategoryCacheOnDeleted::class,
            HandleCategoryDeletedSlug::class,
            HandleCategoryDeletedSeo::class,
            HandleCategoryDeletedMedia::class,
        ],
    ];
}
