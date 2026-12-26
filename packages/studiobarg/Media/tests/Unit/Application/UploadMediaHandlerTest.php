<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Application;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Studiobarg\Media\Application\Commands\UploadMediaCommand;
use Studiobarg\Media\Application\Handlers\UploadMediaHandler;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Events\MediaUploadRequested;
use Studiobarg\Media\Domain\Services\MediaValidator;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

class UploadMediaHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    #[Test]
    public function it_stages_file_saves_pending_metadata_and_dispatches_media_upload_requested_event(): void
    {
        Event::fake([MediaUploadRequested::class]);

        $storage = Mockery::mock(MediaStorageInterface::class);
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $validator = Mockery::mock(MediaValidator::class);

        $tempFile = tempnam(sys_get_temp_dir(), 'test_upload');
        file_put_contents($tempFile, 'file content');
        $uploadedFile = new UploadedFile($tempFile, 'photo.jpg', 'image/jpeg', null, true);

        $context = new MediaContext(
            modelType: 'App\\Models\\User',
            modelId: '1',
            collection: 'avatar',
            uploadedBy: 1,
            meta: ['name' => 'Profile Photo']
        );

        $command = new UploadMediaCommand($uploadedFile, $context);
        $expectedHash = hash_file('sha256', $tempFile);

        // 1. Validator called
        $validator->shouldReceive('validate')
            ->once()
            ->with($uploadedFile);

        // 2. Content hash deduplication check (not found)
        $repository->shouldReceive('findByContentHash')
            ->once()
            ->with($expectedHash)
            ->andReturn(null);

        // 3. Staging to temporary disk
        $storage->shouldReceive('stage')
            ->once()
            ->with($uploadedFile)
            ->andReturn('media_temp/staged_123.jpg');

        // 4. Storing initial metadata with status pending
        $pendingDto = new MediaDTO(
            id: '01STAGED123',
            name: 'Profile Photo',
            fileName: 'photo.jpg',
            mimeType: 'image/jpeg',
            disk: 'public',
            collection: 'avatar',
            size: filesize($tempFile),
            modelType: 'App\\Models\\User',
            modelId: '1',
            status: 'pending',
            contentHash: $expectedHash,
            cdnUrl: null,
            customProperties: ['temp_path' => 'media_temp/staged_123.jpg'],
            generatedConversions: [],
            orderColumn: 0,
            createdAt: new \DateTimeImmutable(),
            updatedAt: new \DateTimeImmutable()
        );

        $storage->shouldReceive('storeInitial')
            ->once()
            ->with($uploadedFile, 'media_temp/staged_123.jpg', $context, $expectedHash)
            ->andReturn($pendingDto);

        $handler = new UploadMediaHandler($storage, $repository, $validator);
        $result = $handler->handle($command);

        // Handler returns pending DTO immediately
        $this->assertSame($pendingDto, $result);
        $this->assertTrue($result->isPending());

        // Domain event MediaUploadRequested was dispatched
        Event::assertDispatched(MediaUploadRequested::class, function (MediaUploadRequested $event) use ($pendingDto, $context) {
            return $event->media === $pendingDto
                && $event->tempPath === 'media_temp/staged_123.jpg'
                && $event->context === $context;
        });

        @unlink($tempFile);
    }
}
