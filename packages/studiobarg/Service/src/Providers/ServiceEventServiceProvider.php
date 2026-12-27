<?php
namespace Studiobarg\Service\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

// Import Events and Listeners
use Studiobarg\Service\Domain\Events\ServiceUpdated;
use Studiobarg\Service\Application\Listeners\ClearServiceCacheListener;
// use Modules\Service\Domain\Events\ServiceDeleted;

class ServiceEventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the Service module.
     *
     * @var array
     */
    protected $listen = [
        ServiceUpdated::class => [
            ClearServiceCacheListener::class,
        ],
        // سایر رویدادهای مربوط به این ماژول
        /*
        ServiceDeletedEvent::class => [
            ClearServiceCacheListener::class,
        ],
        */
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();
    }
}
