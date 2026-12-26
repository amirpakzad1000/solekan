<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Application;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Studiobarg\Media\Application\DTOs\UploadChunkDTO;
use Studiobarg\Media\Application\Services\ChunkedMediaUploadService;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Events\MediaUploadRequested;
use Studiobarg\Media\Domain\Services\MediaValidator;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

class ChunkedMediaUploadServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private MediaValidator $validator;
    private MediaStorageInterface $storage;
    private MediaRepositoryInterface $repository;
    private ChunkedMediaUploadService $service;
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['media.temp_disk' => 'local']);

        $this->validator = Mockery::mock(MediaValidator::class);
        $this->storage = Mockery::mock(MediaStorageInterface::class);
        $this->repository = Mockery::mock(MediaRepositoryInterface::class);

        $this->service = new ChunkedMediaUploadService(
            $this->validator,
            $this->storage,
            $this->repository
        );

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'chunk_tests_' . uniqid();
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    private function createChunkFile(string $content): UploadedFile
    {
        $path = $this->tempDir . '/chunk_' . uniqid() . '.part';
        file_put_contents($path, $content);

        return new UploadedFile($path, 'chunk.part', 'application/octet-stream', null, true);
    }

    #[Test]
    public function it_handles_first_non_final_chunk_and_reports_in_progress(): void
    {
        $chunk1 = $this->createChunkFile('CHUNK_PART_1_');
        $context = new MediaContext('App\\Models\\User', '1', 'videos', 1);

        $dto = new UploadChunkDTO(
            uploadId: 'upload-session-123',
            chunkIndex: 0,
            totalChunks: 2,
            chunkFile: $chunk1,
            fileName: 'video.mp4',
            totalSize: 26, // 'CHUNK_PART_1_' (13 bytes) + 'CHUNK_PART_2_' (13 bytes)
            context: $context
        );

        $result = $this->service->handleChunk($dto);

        $this->assertFalse($result->isCompleted);
        $this->assertEquals(0, $result->chunkIndex);
        $this->assertEquals(2, $result->totalChunks);
        $this->assertEquals(13, $result->bytesReceived);
        $this->assertNull($result->media);

        // Check status
        $status = $this->service->getStatus('upload-session-123');
        $this->assertEquals('in_progress', $status['status']);
        $this->assertEquals(1, $status['received_count']);
    }

    #[Test]
    public function it_assembles_final_chunk_validates_and_dispatches_media_upload_requested_event(): void
    {
        Event::fake([MediaUploadRequested::class]);

        $chunk1 = $this->createChunkFile('HELLO_');
        $chunk2 = $this->createChunkFile('WORLD!');
        $context = new MediaContext('App\\Models\\Property', '42', 'gallery', 1);

        $uploadId = 'upload-assemble-xyz';
        $totalSize = 12; // 'HELLO_WORLD!'

        // Chunk 0
        $dto0 = new UploadChunkDTO(
            uploadId: $uploadId,
            chunkIndex: 0,
            totalChunks: 2,
            chunkFile: $chunk1,
            fileName: 'photo.jpg',
            totalSize: $totalSize,
            context: $context
        );
        $res0 = $this->service->handleChunk($dto0);
        $this->assertFalse($res0->isCompleted);

        // Chunk 1 (final)
        $dto1 = new UploadChunkDTO(
            uploadId: $uploadId,
            chunkIndex: 1,
            totalChunks: 2,
            chunkFile: $chunk2,
            fileName: 'photo.jpg',
            totalSize: $totalSize,
            context: $context
        );

        $expectedHash = hash('sha256', 'HELLO_WORLD!');

        // Validator should receive assembled file
        $this->validator->shouldReceive('validate')
            ->once()
            ->with(Mockery::type(UploadedFile::class));

        // Deduplication check
        $this->repository->shouldReceive('findByContentHash')
            ->once()
            ->with($expectedHash)
            ->andReturn(null);

        // Storage staging
        $this->storage->shouldReceive('stage')
            ->once()
            ->with(Mockery::type(UploadedFile::class))
            ->andReturn('media_temp/assembled_123.jpg');

        $pendingMedia = new MediaDTO(
            id: '01ASSEMBLED_MEDIA',
            name: 'photo',
            fileName: 'photo.jpg',
            mimeType: 'image/jpeg',
            disk: 'public',
            collection: 'gallery',
            size: $totalSize,
            modelType: 'App\\Models\\Property',
            modelId: '42',
            status: 'pending',
            contentHash: $expectedHash,
            cdnUrl: null,
            customProperties: [],
            generatedConversions: [],
            orderColumn: 0,
            createdAt: new \DateTimeImmutable(),
            updatedAt: new \DateTimeImmutable()
        );

        // Storage initial save
        $this->storage->shouldReceive('storeInitial')
            ->once()
            ->with(Mockery::type(UploadedFile::class), 'media_temp/assembled_123.jpg', $context, $expectedHash)
            ->andReturn($pendingMedia);

        $res1 = $this->service->handleChunk($dto1);

        $this->assertTrue($res1->isCompleted);
        $this->assertSame($pendingMedia, $res1->media);
        $this->assertEquals($totalSize, $res1->bytesReceived);

        // Domain event was dispatched
        Event::assertDispatched(MediaUploadRequested::class, function (MediaUploadRequested $event) use ($pendingMedia, $context) {
            return $event->media === $pendingMedia
                && $event->tempPath === 'media_temp/assembled_123.jpg'
                && $event->context === $context;
        });

        // Staging chunks cleaned up
        $status = $this->service->getStatus($uploadId);
        $this->assertEquals('not_found', $status['status']);
    }

    #[Test]
    public function it_cancels_upload_and_purges_stored_chunks(): void
    {
        $chunk = $this->createChunkFile('SOME_CONTENT');
        $context = new MediaContext('App\\Models\\User', '1', 'avatar', 1);

        $dto = new UploadChunkDTO(
            uploadId: 'upload-cancel-test',
            chunkIndex: 0,
            totalChunks: 5,
            chunkFile: $chunk,
            fileName: 'huge.mp4',
            totalSize: 500,
            context: $context
        );

        $this->service->handleChunk($dto);
        $this->assertEquals('in_progress', $this->service->getStatus('upload-cancel-test')['status']);

        $this->service->cancel('upload-cancel-test');
        $this->assertEquals('not_found', $this->service->getStatus('upload-cancel-test')['status']);
    }
}

