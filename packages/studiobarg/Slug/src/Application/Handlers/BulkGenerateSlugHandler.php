<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Handlers;

use Studiobarg\Slug\Application\Commands\BulkGenerateSlugCommand;
use Studiobarg\Slug\Infrastructure\Jobs\BulkGenerateSlugJob;

class BulkGenerateSlugHandler
{
    public function handle(BulkGenerateSlugCommand $command): void
    {
        foreach (array_chunk($command->modelIds, 100) as $chunk) {
            BulkGenerateSlugJob::dispatch(
                modelType: $command->modelType,
                modelIds: $chunk,
                locale: $command->locale,
            )->onQueue((string) config('slug.queue.queue_name', 'slugs'));
        }
    }
}
