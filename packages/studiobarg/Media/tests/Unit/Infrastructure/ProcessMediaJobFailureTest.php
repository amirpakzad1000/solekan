<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Infrastructure;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Events\MediaProcessingFailed;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Infrastructure\Jobs\ProcessMediaJob;
use Studiobarg\Media\Infrastructure\Processors\MediaProcessorRegistry;
use Studiobarg\Media\Application\Listeners\HandleDeadLetterMedia;

class ProcessMediaJobFailureTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    #[Test]
    public function it_catches_processing_failure_updates_status_cleans_temp_file_and_dispatches_failed_event(): void
    {
        Event::fake([MediaProcessingFailed::class]);
        Storage::fake('local');

        // Create dummy temporary staged file on disk
        $tempPath = 'media-staging/temp-failing-file.mp4';
        Storage::disk('local')->put($tempPath, 'fake video data');
        $this->assertTrue(Storage::disk('local')->exists($tempPath));

        $mediaDto = new MediaDTO(
            id: 'media-fail-123',
            name: 'bad_video',
            fileName: 'bad_video.mp4',
            mimeType: 'video/mp4',
            size: 1024,
            status: 'pending',
            customProperties: ['temp_path' => $tempPath]
        );

        $context = new MediaContext(
            modelType: 'App\\Models\\Post',
            modelId: '10',
            collection: 'videos',
            uploadedBy: 1
        );

        $job = new ProcessMediaJob(
            media: $mediaDto,
            context: $context,
            tempPath: $tempPath
        );

        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $registry = Mockery::mock(MediaProcessorRegistry::class);

        // Record check (returns pending)
        $repository->shouldReceive('findById')
            ->once()
            ->with('media-fail-123')
            ->andReturn($mediaDto);

        // Status updated to processing
        $repository->shouldReceive('updateStatus')
            ->once()
            ->with('media-fail-123', 'processing');

        // Storage finalize processing succeeds or fails
        $storage->shouldReceive('finalizeProcessing')
            ->once()
            ->with('media-fail-123', $tempPath, $context)
            ->andThrow(new \RuntimeException('FFmpeg video transcode failed: corrupted stream'));

        // Repository marks status as failed upon error
        $repository->shouldReceive('updateStatus')
            ->once()
            ->with('media-fail-123', 'failed');

        $exceptionThrown = false;
        try {
            $job->handle($registry, $repository, $storage);
        } catch (\Throwable $e) {
            $exceptionThrown = true;
            $this->assertStringContainsString('FFmpeg video transcode failed', $e->getMessage());
        }

        $this->assertTrue($exceptionThrown, 'ProcessMediaJob must rethrow exception to let queue worker manage backoff/retries');

        // Verify temp file was securely deleted upon failure
        $this->assertFalse(Storage::disk('local')->exists($tempPath), 'Temporary file must be deleted to prevent storage leak');

        // Verify MediaProcessingFailed was dispatched
        Event::assertDispatched(MediaProcessingFailed::class, function (MediaProcessingFailed $event) use ($tempPath) {
            return $event->media->id === 'media-fail-123'
                && $event->tempPath === $tempPath
                && str_contains($event->reason, 'FFmpeg video transcode failed');
        });
    }

    #[Test]
    public function it_cleans_up_staged_file_when_all_retries_exhausted_in_on_failed(): void
    {
        Event::fake([MediaProcessingFailed::class]);
        Storage::fake('local');

        $tempPath = 'media-staging/exhausted-job.mp4';
        Storage::disk('local')->put($tempPath, 'fake video data');
        $this->assertTrue(Storage::disk('local')->exists($tempPath));

        $mediaDto = new MediaDTO(
            id: 'media-fail-456',
            name: 'bad_video_retry',
            fileName: 'bad_video.mp4',
            mimeType: 'video/mp4',
            size: 2048,
            status: 'failed',
            customProperties: ['temp_path' => $tempPath]
        );

        $context = new MediaContext(
            modelType: 'App\\Models\\Post',
            modelId: '10',
            collection: 'videos',
            uploadedBy: 1
        );

        $job = new ProcessMediaJob(
            media: $mediaDto,
            context: $context,
            tempPath: $tempPath
        );

        $exception = new \RuntimeException('Permanent worker timeout');
        $job->failed($exception);

        $this->assertFalse(Storage::disk('local')->exists($tempPath), 'Temp file must be wiped out on permanent failure');

        Event::assertDispatched(MediaProcessingFailed::class, function (MediaProcessingFailed $event) use ($tempPath) {
            return $event->media->id === 'media-fail-456'
                && $event->tempPath === $tempPath
                && str_contains($event->reason, 'Permanent worker timeout');
        });
    }

    #[Test]
    public function dead_letter_handler_updates_db_and_purges_staged_file_and_leftover_chunks(): void
    {
        Storage::fake('local');

        $tempPath = 'media-staging/dlq-orphan.jpg';
        Storage::disk('local')->put($tempPath, 'fake orphan image');
        $this->assertTrue(Storage::disk('local')->exists($tempPath));

        $uploadId = 'chunk-session-789';
        $chunkDir = 'chunks/' . $uploadId;
        Storage::disk('local')->put($chunkDir . '/chunk_0', 'part 1');
        Storage::disk('local')->put($chunkDir . '/chunk_1', 'part 2');
        $this->assertTrue(Storage::disk('local')->exists($chunkDir . '/chunk_0'));

        $mediaDto = new MediaDTO(
            id: 'media-dlq-789',
            name: 'dlq_test',
            fileName: 'dlq_test.jpg',
            mimeType: 'image/jpeg',
            size: 4096,
            status: 'pending',
            customProperties: [
                'temp_path' => $tempPath,
                'upload_id' => $uploadId,
            ]
        );

        $context = new MediaContext(
            modelType: 'App\\Models\\Post',
            modelId: '10',
            collection: 'images',
            uploadedBy: 1
        );

        $event = new MediaProcessingFailed(
            media: $mediaDto,
            context: $context,
            reason: 'Decompression bomb detected',
            exception: new \RuntimeException('Decompression bomb detected'),
            tempPath: $tempPath
        );

        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $repository->shouldReceive('updateStatus')
            ->once()
            ->with('media-dlq-789', 'failed');

        $listener = new HandleDeadLetterMedia($repository);
        $listener->handle($event);

        // Temp staged file must be purged
        $this->assertFalse(Storage::disk('local')->exists($tempPath));

        // Chunk staging directory must be deleted
        $this->assertFalse(Storage::disk('local')->exists($chunkDir . '/chunk_0'));
    }
}

