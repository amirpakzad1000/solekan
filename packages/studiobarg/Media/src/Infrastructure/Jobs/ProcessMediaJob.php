<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Events\MediaProcessed;
use Studiobarg\Media\Domain\Events\MediaProcessingFailed;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Infrastructure\Processors\MediaProcessorRegistry;

/**
 * Async Job: ProcessMediaJob
 *
 * Background pipeline for processing staged media files:
 * - Generates derived image conversions (thumbnails, previews, WebP, AVIF)
 * - Strips sensitive EXIF/GPS metadata
 * - Compresses video files
 * - Resilient failure handling: securely deletes temporary staged files upon failure to prevent storage leaks
 *
 * Retry policy  : 3 attempts, exponential backoff (60s, 120s, 240s).
 * Timeout       : 5 minutes.
 * Idempotency   : exits cleanly if record is already 'ready'.
 * Dead-letter   : onFailed() fires MediaProcessingFailed to trigger DLQ processing.
 */
final class ProcessMediaJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** Exponential backoff in seconds between retry attempts */
    public array $backoff = [60, 120, 240];

    /** Kill the job after 5 minutes to prevent queue starvation */
    public int $timeout = 300;

    public function __construct(
        public readonly MediaDTO     $media,
        public readonly MediaContext $context,
        public readonly ?string      $tempPath = null,
    ) {
        $this->onQueue((string) config('media.processing_queue', 'media'));
    }

    public function handle(
        MediaProcessorRegistry   $registry,
        MediaRepositoryInterface $repository,
        MediaStorageInterface    $storage,
    ): void {
        // 1. Idempotency guard: skip if already completed
        $current = $repository->findById($this->media->id);

        if ($current === null) {
            Log::warning('ProcessMediaJob: record not found, skipping', ['id' => $this->media->id]);
            return;
        }

        if ($current->isReady()) {
            Log::info('ProcessMediaJob: already ready, skipping (idempotent)', ['id' => $this->media->id]);
            return;
        }

        // 2. Mark status as processing before executing heavy work
        $repository->updateStatus($this->media->id, 'processing');

        try {
            $workingDto = $this->media;

            // 3. Finalize storage: moves staged file to permanent disk, strips EXIF, generates WebP & AVIF
            if ($this->tempPath !== null) {
                $workingDto = $storage->finalizeProcessing(
                    mediaId: $this->media->id,
                    tempPath: $this->tempPath,
                    context: $this->context
                );
            }

            // 4. Execute registered processors (Spatie derived file conversions, etc.)
            $result = $registry->process($workingDto);

            // 5. Update record status to 'ready'
            $repository->updateStatus($this->media->id, 'ready');

            event(new MediaProcessed($result, $this->context));
        } catch (\Throwable $e) {
            Log::error('ProcessMediaJob encountered processing error', [
                'media_id'  => $this->media->id,
                'temp_path' => $this->tempPath,
                'error'     => $e->getMessage(),
            ]);

            // CRITICAL: Clean up temporary staged file upon failure to prevent disk leaks
            if ($this->tempPath !== null) {
                $this->secureCleanupTempFile($this->tempPath);
            }

            // Update status to 'failed' in database
            $repository->updateStatus($this->media->id, 'failed');

            // Dispatch domain failure event (captured by DLQ)
            event(new MediaProcessingFailed(
                media: $this->media,
                context: $this->context,
                reason: $e->getMessage(),
                exception: $e,
                tempPath: $this->tempPath,
            ));

            throw $e;
        }
    }

    /**
     * Called by Laravel after all retry attempts are exhausted.
     */
    public function failed(\Throwable $exception): void
    {
        $this->onFailed($exception);
    }

    /**
     * DLQ threshold reached hook.
     */
    public function onFailed(\Throwable $exception): void
    {
        Log::error('ProcessMediaJob exhausted all retries (DLQ threshold reached)', [
            'media_id' => $this->media->id,
            'error'    => $exception->getMessage(),
        ]);

        if ($this->tempPath !== null) {
            $this->secureCleanupTempFile($this->tempPath);
        }

        event(new MediaProcessingFailed(
            media: $this->media,
            context: $this->context,
            reason: $exception->getMessage(),
            exception: $exception,
            tempPath: $this->tempPath,
        ));
    }

    /**
     * Securely purge temporary staged files from the staging disk.
     */
    private function secureCleanupTempFile(string $tempPath): void
    {
        try {
            $tempDisk = Storage::disk((string) config('media.temp_disk', 'local'));
            if ($tempDisk->exists($tempPath)) {
                $tempDisk->delete($tempPath);
                Log::info('ProcessMediaJob: Staged temp file securely deleted upon job failure', [
                    'path' => $tempPath,
                ]);
            }
        } catch (\Throwable $cleanupEx) {
            Log::warning('ProcessMediaJob: Failed to delete temp file on failure', [
                'temp_path' => $tempPath,
                'error'     => $cleanupEx->getMessage(),
            ]);
        }
    }
}
