<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Studiobarg\Media\Domain\Events\MediaProcessed;

/**
 * Single responsibility: update any search index or media cache entry
 * once processing (conversions) is complete.
 */
final class UpdateMediaIndex implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'indexing';

    public int $tries = 3;

    public int $backoff = 15;

    public function handle(MediaProcessed $event): void
    {
        $cacheKey = "media:{$event->result->mediaId}";

        // Bust the per-media cache so the next request re-fetches 'ready' status.
        Cache::forget($cacheKey);

        // TODO: push to a search index (Meilisearch, Elasticsearch, Algolia, …)
        // SearchIndex::upsert('media', $event->result->mediaId, [...]);
    }
}
