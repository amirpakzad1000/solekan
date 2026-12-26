<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Events\MediaProcessingFailed;

/**
 * Dead-Letter Queue (DLQ) Listener
 *
 * Responsibilities:
 * 1. Persists the 'failed' status to database so consumers/UI are alerted.
 * 2. CRITICAL: Performs secure cleanup of temporary staged files and leftover chunks,
 *    preventing disk leaks on failed transcodes or unprocessable files.
 * 3. Logs critical forensic context and exceptions.
 */
final class HandleDeadLetterMedia implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'dead-letter';

    public int $tries = 1; // Dead-letter handler must not retry itself.

    public function __construct(
        private readonly MediaRepositoryInterface $repository,
    ) {}

    public function handle(MediaProcessingFailed $event): void
    {
        // 1. Persist the failed status so the UI and queries reflect it immediately
        $this->repository->updateStatus($event->media->id, 'failed');

        // 2. CRITICAL: Secure storage cleanup sweep
        $tempDisk = Storage::disk((string) config('media.temp_disk', 'local'));
        $tempPath = $event->tempPath ?? $event->media->getCustomProperty('temp_path');

        if ($tempPath !== null && is_string($tempPath)) {
            try {
                if ($tempDisk->exists($tempPath)) {
                    $tempDisk->delete($tempPath);
                    Log::info('HandleDeadLetterMedia: Purged orphan temporary staged file', ['path' => $tempPath]);
                }
            } catch (\Throwable $e) {
                Log::warning('HandleDeadLetterMedia: Failed to purge temporary file on failure', [
                    'path'  => $tempPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 3. Purge any leftover chunk staging directory if upload_id was tracked
        $uploadId = $event->media->getCustomProperty('upload_id');
        if ($uploadId !== null && is_string($uploadId)) {
            try {
                $safeUploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $uploadId);
                $tempDisk->deleteDirectory('chunks/' . $safeUploadId);
                Log::info('HandleDeadLetterMedia: Purged leftover chunks directory', ['upload_id' => $uploadId]);
            } catch (\Throwable) {
                // Ignore directory deletion warning
            }
        }

        // 4. Critical DLQ audit logging
        Log::critical('Media processing permanently failed (Dead Letter Queue)', [
            'media_id'   => $event->media->id,
            'model_type' => $event->context->modelType,
            'model_id'   => $event->context->modelId,
            'collection' => $event->context->collection,
            'reason'     => $event->reason,
            'exception'  => $event->exception->getMessage(),
            'trace'      => $event->exception->getTraceAsString(),
        ]);
    }
}
