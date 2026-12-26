<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Presentation;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Studiobarg\Media\Application\Commands\UploadMediaCommand;
use Studiobarg\Media\Application\DTOs\ChunkedUploadResult;
use Studiobarg\Media\Application\DTOs\UploadChunkDTO;
use Studiobarg\Media\Application\Handlers\UploadMediaHandler;
use Studiobarg\Media\Application\Services\ChunkedMediaUploadService;
use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Presentation\Http\Controllers\UploadController;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Studiobarg\Media\Presentation\Http\Requests\UploadMediaRequest;

class UploadControllerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected function setUp(): void
    {
        parent::setUp();
        Gate::before(fn () => true);
    }

    #[Test]
    public function it_returns_202_accepted_with_json_when_file_upload_is_asynchronous(): void
    {
        $handler = Mockery::mock(UploadMediaHandler::class);
        $chunkService = Mockery::mock(ChunkedMediaUploadService::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);

        $controller = new UploadController($handler, $chunkService, $urlResolver);

        $tempFile = tempnam(sys_get_temp_dir(), 'test_ctrl_upload');
        file_put_contents($tempFile, 'controller test file');
        $uploadedFile = new UploadedFile($tempFile, 'avatar.png', 'image/png', null, true);

        $request = UploadMediaRequest::create('/api/media/upload', 'POST', [
            'model_type' => 'App\\Models\\User',
            'model_id'   => '42',
            'collection' => 'avatar',
            'name'       => 'My Avatar',
            'alt_text'   => 'User profile picture',
        ], [], ['file' => $uploadedFile]);

        $user = new class extends Authenticatable {
            public function getAuthIdentifier() { return 42; }
            public function getKey() { return 42; }
        };
        $request->setUserResolver(fn () => $user);

        $pendingMediaDto = new MediaDTO(
            id: 'media-async-999',
            name: 'My Avatar',
            fileName: 'avatar.png',
            mimeType: 'image/png',
            size: 1024,
            status: 'pending',
            customProperties: ['alt_text' => 'User profile picture']
        );

        $handler->shouldReceive('handle')
            ->once()
            ->withArgs(function (UploadMediaCommand $cmd) {
                return $cmd->context->modelType === 'App\\Models\\User'
                    && $cmd->context->collection === 'avatar'
                    && $cmd->context->getMeta('alt_text') === 'User profile picture';
            })
            ->andReturn($pendingMediaDto);

        $urlResolver->shouldReceive('resolve')
            ->once()
            ->with('media-async-999')
            ->andReturn('https://cdn.studiobarg.com/media/media-async-999/avatar.png');

        $response = $controller->upload($request);
        // echo $response->getContent();
        $this->assertSame(202, $response->getStatusCode(), 'Response: ' . $response->getContent());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertEquals('pending', $content['status']);
        $this->assertStringContainsString('asynchronous background processing', $content['message']);
        $this->assertEquals('media-async-999', $content['data']['id']);
        $this->assertEquals('https://cdn.studiobarg.com/media/media-async-999/avatar.png', $content['url']);
    }

    #[Test]
    public function it_returns_200_json_for_in_progress_chunk_upload(): void
    {
        $handler = Mockery::mock(UploadMediaHandler::class);
        $chunkService = Mockery::mock(ChunkedMediaUploadService::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);

        $controller = new UploadController($handler, $chunkService, $urlResolver);

        $tempChunk = tempnam(sys_get_temp_dir(), 'chunk_ctrl_0');
        file_put_contents($tempChunk, 'chunk piece 0');
        $uploadedChunk = new UploadedFile($tempChunk, 'chunk.part', 'application/octet-stream', null, true);

        $request = Request::create('/api/media/chunk', 'POST', [
            'upload_id'    => 'session-abc-123',
            'chunk_index'  => 0,
            'total_chunks' => 3,
            'file_name'    => 'movie.mp4',
            'total_size'   => 15000000,
        ], [], ['file' => $uploadedChunk]);

        $user = new class extends Authenticatable {
            public function getAuthIdentifier() { return 1; }
            public function getKey() { return 1; }
        };
        $request->setUserResolver(fn () => $user);

        $chunkResult = new ChunkedUploadResult(
            uploadId: 'session-abc-123',
            isCompleted: false,
            chunkIndex: 0,
            totalChunks: 3,
            bytesReceived: 5000000,
            message: 'Chunk 1/3 received successfully'
        );

        $chunkService->shouldReceive('handleChunk')
            ->once()
            ->withArgs(function (UploadChunkDTO $dto) {
                return $dto->uploadId === 'session-abc-123'
                    && $dto->chunkIndex === 0
                    && $dto->totalChunks === 3;
            })
            ->andReturn($chunkResult);

        $response = $controller->uploadChunk($request);

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertFalse($content['is_completed']);
        $this->assertEquals('session-abc-123', $content['upload_id']);
        $this->assertEquals(0, $content['chunk_index']);
        $this->assertEquals(5000000, $content['bytes_received']);
    }

    #[Test]
    public function it_returns_202_accepted_json_upon_final_chunk_assembly(): void
    {
        $handler = Mockery::mock(UploadMediaHandler::class);
        $chunkService = Mockery::mock(ChunkedMediaUploadService::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);

        $controller = new UploadController($handler, $chunkService, $urlResolver);

        $tempChunk = tempnam(sys_get_temp_dir(), 'chunk_ctrl_final');
        file_put_contents($tempChunk, 'final chunk piece');
        $uploadedChunk = new UploadedFile($tempChunk, 'chunk.part', 'application/octet-stream', null, true);

        $request = Request::create('/api/media/chunk', 'POST', [
            'upload_id'    => 'session-xyz-789',
            'chunk_index'  => 2,
            'total_chunks' => 3,
            'file_name'    => 'archive.zip',
            'total_size'   => 15000000,
        ], [], ['file' => $uploadedChunk]);

        $user = new class extends Authenticatable {
            public function getAuthIdentifier() { return 1; }
            public function getKey() { return 1; }
        };
        $request->setUserResolver(fn () => $user);

        $finalMediaDto = new MediaDTO(
            id: 'media-final-chunk-789',
            name: 'archive',
            fileName: 'archive.zip',
            mimeType: 'application/zip',
            size: 15000000,
            status: 'pending'
        );

        $completedResult = new ChunkedUploadResult(
            uploadId: 'session-xyz-789',
            isCompleted: true,
            chunkIndex: 2,
            totalChunks: 3,
            bytesReceived: 15000000,
            message: 'All chunks assembled and file staged successfully',
            media: $finalMediaDto
        );

        $chunkService->shouldReceive('handleChunk')
            ->once()
            ->andReturn($completedResult);

        $urlResolver->shouldReceive('resolve')
            ->once()
            ->with('media-final-chunk-789')
            ->andReturn('https://cdn.studiobarg.com/media/media-final-chunk-789/archive.zip');

        $response = $controller->uploadChunk($request);

        $this->assertEquals(202, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertTrue($content['is_completed']);
        $this->assertEquals('pending', $content['status']);
        $this->assertEquals('media-final-chunk-789', $content['data']['id']);
        $this->assertEquals('https://cdn.studiobarg.com/media/media-final-chunk-789/archive.zip', $content['url']);
    }

    #[Test]
    public function it_cancels_chunk_and_returns_json_response(): void
    {
        $handler = Mockery::mock(UploadMediaHandler::class);
        $chunkService = Mockery::mock(ChunkedMediaUploadService::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);

        $controller = new UploadController($handler, $chunkService, $urlResolver);

        $user = new class extends Authenticatable {
            public function getAuthIdentifier() { return 1; }
            public function getKey() { return 1; }
        };
        $this->actingAs($user);
        $this->app['request']->setUserResolver(fn () => $user);

        $chunkService->shouldReceive('assertOwnership')
            ->once()
            ->with('session-to-cancel-999', 1, true);

        $chunkService->shouldReceive('cancel')
            ->once()
            ->with('session-to-cancel-999');

        $response = $controller->cancelChunk('session-to-cancel-999');

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertStringContainsString('cancelled and temporary storage purged', $content['message']);
    }
}
