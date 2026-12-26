<?php

declare(strict_types=1);

namespace Studiobarg\Media\Presentation\Http\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Studiobarg\Media\Application\Commands\UploadMediaCommand;
use Studiobarg\Media\Application\DTOs\UploadChunkDTO;
use Studiobarg\Media\Application\Handlers\UploadMediaHandler;
use Studiobarg\Media\Application\Services\ChunkedMediaUploadService;
use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Domain\Ports\MediaAttachableResolverInterface;
use Studiobarg\Media\Domain\Ports\MediaUploaderResolverInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Presentation\Http\Controllers\Concerns\FormatsMediaUploadResponse;
use Studiobarg\Media\Presentation\Http\Requests\UploadMediaRequest;

/**
 * Presentation Controller: API-First (Headless) Media Ingestion
 *
 * Designed for SPA / React / Vue consumers:
 * - Single-request direct upload: returns HTTP 202 Accepted with pending MediaDTO
 * - Chunked multipart upload: handles chunk streaming, status inquiry, and cancellation
 */
final class UploadController extends Controller
{
    use AuthorizesRequests, FormatsMediaUploadResponse;

    private ?MediaAttachableResolverInterface $attachableResolver = null;
    private ?MediaUploaderResolverInterface $uploaderResolver = null;

    public function __construct(
        private readonly UploadMediaHandler        $handler,
        private readonly ChunkedMediaUploadService $chunkService,
        private readonly MediaUrlResolverInterface $urlResolver,
        ?MediaAttachableResolverInterface          $attachableResolver = null,
        ?MediaUploaderResolverInterface            $uploaderResolver = null,
    ) {
        $this->middleware('auth');
        $this->attachableResolver = $attachableResolver ?? (function_exists('app') && app()->bound(MediaAttachableResolverInterface::class) ? app(MediaAttachableResolverInterface::class) : null);
        $this->uploaderResolver = $uploaderResolver ?? (function_exists('app') && app()->bound(MediaUploaderResolverInterface::class) ? app(MediaUploaderResolverInterface::class) : null);
    }

    /**
     * Blade upload view for traditional admin UI.
     */
    public function index(): View
    {
        $this->authorize('create', MediaModel::class);

        return view('Media::upload');
    }

    /**
     * POST /admin/media/upload or POST /api/media/upload
     * Standardized JSON endpoint for asynchronous file upload.
     */
    public function upload(UploadMediaRequest $request): JsonResponse
    {
        $this->authorizeRequestUser($request, 'create', MediaModel::class);

        try {
            $user = $request->user();
            $rawUserId = $user?->getAuthIdentifier() ?? $user?->getKey() ?? $this->uploaderResolver?->currentUserId();
            $userId = (is_int($rawUserId) || is_string($rawUserId)) && $rawUserId !== '' ? $rawUserId : 0;
            $defaultModelType = $user ? get_class($user) : ($this->uploaderResolver?->defaultModelType() ?? (string) config('auth.providers.users.model', ''));
            $requestedType = $request->input('model_type');
            $resolvedType = $requestedType
                ? ($this->attachableResolver?->resolveClass((string) $requestedType) ?? (string) $requestedType)
                : $defaultModelType;

            $context = new MediaContext(
                modelType: $resolvedType,
                modelId: (string) ($request->input('model_id', (string) $userId)),
                collection: (string) $request->input('collection', 'default'),
                uploadedBy: $userId,
                meta: array_filter([
                    'name'     => $request->input('name'),
                    'alt'      => $request->input('alt_text') ?? $request->input('alt'),
                    'alt_text' => $request->input('alt_text') ?? $request->input('alt'),
                    'title'    => $request->input('title'),
                    'caption'  => $request->input('description') ?? $request->input('caption'),
                ], fn ($val) => $val !== null),
            );

            $command = new UploadMediaCommand(
                file: $request->file('file'),
                context: $context,
            );

            $dto = $this->handler->handle($command);
            $url = $this->urlResolver->resolve($dto->id);

            return $this->buildMediaUploadJsonResponse($dto, $url, 200);

        } catch (\Throwable $e) {
            Log::error('UploadController@upload error: ' . $e->getMessage(), [
                'exception' => $e,
                'file_name' => $request->file('file')?->getClientOriginalName(),
            ]);

            return response()->json([
                'success' => false,
                'status'  => 'failed',
                'message' => 'Upload failed: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/media/chunk
     * Headless endpoint for chunked streaming uploads.
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        $this->authorizeRequestUser($request, 'create', MediaModel::class);

        $request->validate([
            'upload_id'    => 'required|string|max:128|regex:/^[a-zA-Z0-9_-]+$/',
            'chunk_index'  => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1|max:5000',
            'file'         => 'required|file',
            'file_name'    => 'required|string|max:255',
            'total_size'   => 'sometimes|integer|min:0',
        ]);

        try {
            $user = $request->user();
            $rawUserId = $user?->getAuthIdentifier() ?? $user?->getKey() ?? $this->uploaderResolver?->currentUserId();
            $userId = (is_int($rawUserId) || is_string($rawUserId)) && $rawUserId !== '' ? $rawUserId : 0;
            $defaultModelType = $user ? get_class($user) : ($this->uploaderResolver?->defaultModelType() ?? (string) config('auth.providers.users.model', ''));
            $requestedType = $request->input('model_type');
            $resolvedType = $requestedType
                ? ($this->attachableResolver?->resolveClass((string) $requestedType) ?? (string) $requestedType)
                : $defaultModelType;

            $context = new MediaContext(
                modelType: $resolvedType,
                modelId: (string) ($request->input('model_id', (string) $userId)),
                collection: (string) $request->input('collection', 'default'),
                uploadedBy: $userId,
                meta: array_filter([
                    'upload_id' => $request->input('upload_id'),
                    'name'      => $request->input('name') ?? basename((string) $request->input('file_name')),
                    'alt_text'  => $request->input('alt_text'),
                    'title'     => $request->input('title'),
                    'caption'   => $request->input('caption'),
                ], fn ($val) => $val !== null),
            );

            $chunkDto = new UploadChunkDTO(
                uploadId: (string) $request->input('upload_id'),
                chunkIndex: (int) $request->input('chunk_index'),
                totalChunks: (int) $request->input('total_chunks'),
                chunkFile: $request->file('file'),
                fileName: basename((string) $request->input('file_name')),
                totalSize: (int) $request->input('total_size', 0),
                context: $context,
                chunkHash: $request->input('chunk_hash')
            );

            $result = $this->chunkService->handleChunk($chunkDto);

            if (!$result->isCompleted) {
                return response()->json([
                    'success'        => true,
                    'is_completed'   => false,
                    'upload_id'      => $result->uploadId,
                    'chunk_index'    => $result->chunkIndex,
                    'total_chunks'   => $result->totalChunks,
                    'bytes_received' => $result->bytesReceived,
                    'message'        => $result->message,
                ], 200);
            }

            $url = $result->media !== null ? $this->urlResolver->resolve($result->media->id) : null;

            if ($result->media !== null) {
                return $this->buildMediaUploadJsonResponse($result->media, $url, 202, [
                    'is_completed' => true,
                    'upload_id'    => $result->uploadId,
                ]);
            }

            return response()->json([
                'success'          => true,
                'is_completed'     => true,
                'status'           => 'pending',
                'duplicate_reused' => false,
                'upload_id'        => $result->uploadId,
                'message'          => $result->message,
                'data'             => null,
                'url'              => $url,
            ], 202);

        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Chunk upload failed: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * GET /api/media/chunk/{uploadId}
     * Query progress and state of an active chunked upload session.
     */
    public function chunkStatus(string $uploadId): JsonResponse
    {
        $request = request();
        $this->authorizeRequestUser($request, 'create', MediaModel::class);
        $isAdmin = $request->user() !== null && Gate::forUser($request->user())->allows('viewAny', MediaModel::class);
        $this->chunkService->assertOwnership($uploadId, $request->user()?->getKey(), $isAdmin);

        $status = $this->chunkService->getStatus($uploadId);

        if (($status['status'] ?? '') === 'not_found') {
            return response()->json([
                'success' => false,
                'message' => 'Upload session not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $status,
        ]);
    }

    /**
     * DELETE /api/media/chunk/{uploadId}
     * Cancel and purge temporary chunk storage.
     */
    public function cancelChunk(string $uploadId): JsonResponse
    {
        $request = request();
        $this->authorizeRequestUser($request, 'create', MediaModel::class);
        $isAdmin = $request->user() !== null && Gate::forUser($request->user())->allows('viewAny', MediaModel::class);
        $this->chunkService->assertOwnership($uploadId, $request->user()?->getKey(), $isAdmin);

        $this->chunkService->cancel($uploadId);

        return response()->json([
            'success' => true,
            'message' => 'Chunk upload cancelled and temporary storage purged successfully',
        ]);
    }

    /**
     * Enforce fail-closed policy authorization on the resolved request user.
     *
     * @throws AuthorizationException
     */
    private function authorizeRequestUser(Request $request, string $ability, mixed $arguments): void
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthorizationException('Unauthenticated media request.');
        }

        Gate::forUser($user)->authorize($ability, $arguments);
    }
}
