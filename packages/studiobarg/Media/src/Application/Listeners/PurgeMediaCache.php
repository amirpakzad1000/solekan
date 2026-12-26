<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Studiobarg\Media\Domain\Events\MediaDeleted;

/**
 * Single responsibility: purge all cached data related to a deleted media item,
 * including CDN edge cache tags and local response caches.
 */
final class PurgeMediaCache implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'cache';

    public int $tries = 5;

    public int $backoff = 5;

    public function handle(MediaDeleted $event): void
    {
        // Bust local cache entries keyed by media ID.
        Cache::forget("media:{$event->mediaId}");
        Cache::forget("media:url:{$event->mediaId}");

        // Bust the owning model's media list cache.
        $modelCacheKey = sprintf(
            'media:model:%s:%s:%s',
            $event->context->modelType,
            $event->context->modelId,
            $event->context->collection,
        );
        Cache::forget($modelCacheKey);

        // TODO: send CDN purge request, e.g.:
        // CDN::purgeByTag("media-{$event->mediaId}");
    }
}
