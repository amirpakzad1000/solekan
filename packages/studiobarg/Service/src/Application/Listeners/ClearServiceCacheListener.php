<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Listeners;

use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;
use Studiobarg\Service\Domain\Events\ServiceUpdated;

final class ClearServiceCacheListener
{
    public function handle(ServiceUpdated $event): void
    {
        Cache::forget("service.id.{$event->serviceId}");

        if (Cache::getStore() instanceof TaggableStore) {
            Cache::tags(['services'])->flush();
        }
    }
}
