<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Listeners;

use Studiobarg\Media\Domain\Events\MediaUploadRequested;
use Studiobarg\Media\Infrastructure\Jobs\ProcessMediaJob;

/**
 * EDA Listener: handles MediaUploadRequested domain event by dispatching
 * the ProcessMediaJob to the background queue.
 */
final class DispatchProcessMediaJob
{
    public function handle(MediaUploadRequested $event): void
    {
        $dispatchAfterResponse = config('media.dispatch_after_response');
        if ($dispatchAfterResponse === null) {
            $dispatchAfterResponse = app()->environment('local', 'testing');
        }

        if ($dispatchAfterResponse) {
            ProcessMediaJob::dispatchAfterResponse(
                media: $event->media,
                context: $event->context,
                tempPath: $event->tempPath
            );
        } else {
            ProcessMediaJob::dispatch(
                media: $event->media,
                context: $event->context,
                tempPath: $event->tempPath
            );
        }
    }
}

