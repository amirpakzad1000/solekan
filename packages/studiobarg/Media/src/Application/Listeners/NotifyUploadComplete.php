<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Studiobarg\Media\Domain\Events\MediaUploaded;

/**
 * Single responsibility: notify relevant parties when a media upload completes.
 * Extend this to send real notifications (Slack, admin dashboard push, etc.).
 */
final class NotifyUploadComplete implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public int $tries = 3;

    public int $backoff = 10;

    public function handle(MediaUploaded $event): void
    {
        Log::info('Media upload notification', [
            'media_id'   => $event->media->id,
            'collection' => $event->context->collection,
            'model_type' => $event->context->modelType,
            'model_id'   => $event->context->modelId,
            'uploaded_by'=> $event->context->uploadedBy,
        ]);

        // TODO: dispatch a real notification, e.g.:
        // Notification::send(User::find($event->context->uploadedBy), new MediaUploadedNotification($event->media));
    }
}
