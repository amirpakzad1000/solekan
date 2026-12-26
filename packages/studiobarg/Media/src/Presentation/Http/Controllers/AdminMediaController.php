<?php

declare(strict_types=1);

namespace Studiobarg\Media\Presentation\Http\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Studiobarg\Media\Application\Commands\DeleteMediaCommand;
use Studiobarg\Media\Application\Commands\ReplaceMediaCommand;
use Studiobarg\Media\Application\Commands\UpdateMediaCommand;
use Studiobarg\Media\Application\Commands\UploadMediaCommand;
use Studiobarg\Media\Application\DTOs\DeleteMediaDTO;
use Studiobarg\Media\Application\Handlers\DeleteMediaHandler;
use Studiobarg\Media\Application\Handlers\GetMediaHandler;
use Studiobarg\Media\Application\Handlers\ListMediaHandler;
use Studiobarg\Media\Application\Handlers\ReplaceMediaHandler;
use Studiobarg\Media\Application\Handlers\UpdateMediaHandler;
use Studiobarg\Media\Application\Handlers\UploadMediaHandler;
use Studiobarg\Media\Application\Queries\GetMediaQuery;
use Studiobarg\Media\Application\Queries\ListMediaQuery;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Domain\Ports\MediaAttachableResolverInterface;
use Studiobarg\Media\Domain\Ports\MediaUploaderResolverInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Infrastructure\Jobs\RegenerateMediaConversionsJob;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Presentation\Http\Controllers\Concerns\FormatsMediaUploadResponse;
use Studiobarg\Media\Presentation\Http\Requests\BulkDeleteMediaRequest;
use Studiobarg\Media\Presentation\Http\Requests\UpdateMediaRequest;
use Studiobarg\Media\Presentation\Http\Requests\UploadMediaRequest;

/**
 * Admin Media Controller
 * Gallery (HTML) at GET /admin/media; API methods for other consumers.
 */
class AdminMediaController extends Controller
{
    use AuthorizesRequests, FormatsMediaUploadResponse;

    public function __construct(
        private UploadMediaHandler $uploadHandler,
        private DeleteMediaHandler $deleteHandler,
        private GetMediaHandler $getMediaHandler,
        private ListMediaHandler $listMediaHandler,
        private MediaRepositoryInterface $repository,
        private ?ReplaceMediaHandler $replaceHandler = null,
        private ?MediaUrlResolverInterface $urlResolver = null,
        private ?UpdateMediaHandler $updateHandler = null,
        private ?MediaAttachableResolverInterface $attachableResolver = null,
        private ?MediaUploaderResolverInterface $uploaderResolver = null,
    ) {
        $this->middleware('auth');
        $this->replaceHandler ??= app(ReplaceMediaHandler::class);
        $this->urlResolver ??= app(MediaUrlResolverInterface::class);
        $this->updateHandler ??= app(UpdateMediaHandler::class);
        $this->attachableResolver ??= app()->bound(MediaAttachableResolverInterface::class) ? app(MediaAttachableResolverInterface::class) : null;
        $this->uploaderResolver ??= app()->bound(MediaUploaderResolverInterface::class) ? app(MediaUploaderResolverInterface::class) : null;
    }

    /**
     * GET /admin/media — Gallery page with filters and grid.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeRequestUser($request, 'viewAny', MediaModel::class);

        $query = new ListMediaQuery(
            modelType: $request->get('model_type'),
            collectionName: $request->get('collection_name'),
            dateFrom: $request->get('date_from'),
            dateTo: $request->get('date_to'),
            search: $request->get('search'),
            orphanOnly: $request->boolean('orphan'),
            mimeType: $request->get('mime_type'),
            perPage: (int) $request->get('per_page', (int) config('media.gallery_per_page', 24)),
            page: (int) $request->get('page', 1)
        );

        $result = $this->listMediaHandler->handle($query);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result['pagination'],
            ]);
        }

        $modelTypes = MediaModel::query()
            ->select('model_type')
            ->whereNotNull('model_type')
            ->distinct()
            ->pluck('model_type');

        $collectionNames = MediaModel::query()
            ->select('collection_name')
            ->distinct()
            ->pluck('collection_name');

        return view('Media::admin.gallery', [
            'media' => $result['data'],
            'pagination' => $result['pagination'],
            'modelTypes' => $modelTypes,
            'collectionNames' => $collectionNames,
            'filters' => [
                'model_type' => $request->get('model_type'),
                'collection_name' => $request->get('collection_name'),
                'date_from' => $request->get('date_from'),
                'date_to' => $request->get('date_to'),
                'search' => $request->get('search'),
                'orphan' => $request->boolean('orphan'),
            ],
        ]);
    }

    /**
     * PATCH /admin/media/{media} — Update alt/description (custom_properties).
     */
    public function update(UpdateMediaRequest $request, MediaModel $media): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $media);

        $alt = [
            'fa' => $request->input('alt.fa') ?? (is_array($request->input('alt')) ? ($request->input('alt.fa') ?? $request->input('alt')['fa'] ?? null) : $request->input('alt')),
            'en' => $request->input('alt.en') ?? (is_array($request->input('alt')) ? ($request->input('alt.en') ?? $request->input('alt')['en'] ?? null) : null),
        ];

        $description = [
            'fa' => $request->input('description.fa') ?? (is_array($request->input('description')) ? ($request->input('description.fa') ?? $request->input('description')['fa'] ?? null) : $request->input('description')),
            'en' => $request->input('description.en') ?? (is_array($request->input('description')) ? ($request->input('description.en') ?? $request->input('description')['en'] ?? null) : null),
        ];

        // Store multilingual SEO data using Spatie's native setCustomProperty
        $media->setCustomProperty('alt', [
            'fa' => $alt['fa'],
            'en' => $alt['en'],
        ]);
        $media->setCustomProperty('alt_text', [
            'fa' => $alt['fa'],
            'en' => $alt['en'],
        ]);
        $media->setCustomProperty('description', [
            'fa' => $description['fa'],
            'en' => $description['en'],
        ]);
        $media->setCustomProperty('caption', [
            'fa' => $description['fa'],
            'en' => $description['en'],
        ]);
        $media->setCustomProperty('seo', [
            'alt_text' => $alt,
            'caption'  => $description,
        ]);

        if ($request->filled('name')) {
            $media->name = $request->input('name');
        }

        if ($media->exists) {
            $media->save();
        }

        // Also sync CQRS command if handler is available
        $dto = null;
        if ($this->updateHandler !== null) {
            try {
                $command = new UpdateMediaCommand(
                    mediaId: (string) $media->id,
                    alt: (array) $alt,
                    description: (array) $description,
                    name: $request->input('name')
                );
                $dto = $this->updateHandler->handle($command);
            } catch (\Throwable) {
                // Resilient fallback
            }
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => __('Media updated successfully'),
                'data' => $dto ? $dto->toArray() : $media->fresh(),
            ]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', __('Media updated successfully'));
    }

    /**
     * DELETE /admin/media/{media} — Delete one media (file + record).
     */
    public function destroy(MediaModel $media): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $media);

        $dto = DeleteMediaDTO::fromId((string) $media->id);
        $command = new DeleteMediaCommand($dto);
        $this->deleteHandler->handle($command);

        if (request()->expectsJson() || request()->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => __('Media deleted successfully'),
            ]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', __('Media deleted successfully'));
    }

    /**
     * POST /admin/media/bulk-delete — Bulk delete or detach (admin only; middleware enforces).
     * When detach=1 (or config bulk_delete_mode=detach), only clears model_type/model_id; file is kept.
     */
    public function bulkDestroy(BulkDeleteMediaRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeRequestUser($request, 'viewAny', MediaModel::class);

        $ids = $request->validated()['ids'];
        $detach = $request->has('detach')
            ? $request->boolean('detach')
            : (config('media.bulk_delete_mode', 'hard') === 'detach');

        if ($detach) {
            $authorizedIds = [];
            $failedIds = [];
            foreach ($ids as $mediaId) {
                $media = MediaModel::find($mediaId);
                if (!$media) {
                    $failedIds[$mediaId] = __('Media not found');
                    continue;
                }
                if (!$this->userCan($request, 'delete', $media)) {
                    $failedIds[$mediaId] = __('Forbidden');
                    continue;
                }
                $authorizedIds[] = $mediaId;
            }
            $count = !empty($authorizedIds) ? $this->repository->detachBulk($authorizedIds) : 0;
            $message = __('Successfully detached :count media items', ['count' => $count]);
        } else {
            $deletedCount = 0;
            $failedIds = [];
            foreach ($ids as $mediaId) {
                $media = MediaModel::find($mediaId);
                if (!$media) {
                    $failedIds[$mediaId] = __('Media not found');
                    continue;
                }
                if (!$this->userCan($request, 'delete', $media)) {
                    $failedIds[$mediaId] = __('Forbidden');
                    continue;
                }
                try {
                    $dto = DeleteMediaDTO::fromId($mediaId);
                    $command = new DeleteMediaCommand($dto);
                    $this->deleteHandler->handle($command);
                    $deletedCount++;
                } catch (\Throwable $e) {
                    $failedIds[$mediaId] = $e->getMessage();
                    Log::warning('Media bulk delete failed', [
                        'media_id' => $mediaId,
                        'reason' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }
            $count = $deletedCount;
            $message = $deletedCount > 0
                ? __('Successfully deleted :count media files', ['count' => $deletedCount])
                : __('No media deleted');
            if (count($failedIds) > 0) {
                $message .= ' ' . __(':failed failed', ['failed' => count($failedIds)]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'deleted_count' => $count,
                'failed_ids' => $failedIds ?? [],
            ]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', $message)
            ->with('bulk_delete_result', ['deleted_count' => $count, 'failed_ids' => $failedIds ?? []]);
    }

    /**
     * POST /admin/media/{media}/regenerate-conversions — Regenerate conversions for one media (optionally only 'public').
     */
    public function regenerateConversions(Request $request, MediaModel $media): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $media);

        $only = $request->boolean('only_public') ? ['public'] : [];

        RegenerateMediaConversionsJob::dispatch($media->id, $only);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Regeneration queued for media :id', ['id' => $media->id]),
            ]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', __('Regeneration queued for media :id', ['id' => $media->id]));
    }

    /**
     * POST /admin/media/regenerate-conversions — Bulk regenerate conversions (queued).
     */
    public function bulkRegenerateConversions(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeRequestUser($request, 'viewAny', MediaModel::class);

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|string',
            'only_public' => 'sometimes|boolean',
        ]);

        $ids = $request->input('ids', []);
        $only = $request->boolean('only_public') ? ['public'] : [];

        foreach ($ids as $mediaId) {
            $media = MediaModel::find($mediaId);
            if ($media && $this->userCan($request, 'update', $media)) {
                RegenerateMediaConversionsJob::dispatch($media->id, $only);
            }
        }

        $message = __('Regeneration queued for :count media items', ['count' => count($ids)]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('admin.media.index')->with('success', $message);
    }

    /**
     * API: list media (JSON).
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $this->authorizeRequestUser($request, 'viewAny', MediaModel::class);

        $query = new ListMediaQuery(
            modelType: $request->get('model_type'),
            collectionName: $request->get('collection'),
            dateFrom: $request->get('date_from'),
            dateTo: $request->get('date_to'),
            search: $request->get('search'),
            orphanOnly: $request->boolean('orphan'),
            mimeType: $request->get('type'),
            perPage: (int) $request->get('per_page', 20),
            page: (int) $request->get('page', 1)
        );

        $result = $this->listMediaHandler->handle($query);

        return response()->json([
            'success' => true,
            'data' => $result['data'],
            'pagination' => $result['pagination'],
        ]);
    }

    public function store(UploadMediaRequest $request): JsonResponse|RedirectResponse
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

            $files = $request->file('file');
            $lastMedia = null;

            if (is_array($files)) {
                foreach ($files as $singleFile) {
                    if ($singleFile) {
                        $command = new UploadMediaCommand(file: $singleFile, context: $context);
                        $lastMedia = $this->uploadHandler->handle($command);
                    }
                }
            } else {
                $command = new UploadMediaCommand(file: $files, context: $context);
                $lastMedia = $this->uploadHandler->handle($command);
            }

            if (!$request->expectsJson() && !$request->is('api/*')) {
                $flashMessage = ($lastMedia && $lastMedia->duplicateReused)
                    ? self::DUPLICATE_REUSED_MESSAGE
                    : __('Media uploaded successfully');

                return redirect()->route('admin.media.index')
                    ->with('success', $flashMessage);
            }

            $url = null;
            if ($lastMedia) {
                $mediaRecord = MediaModel::find($lastMedia->id);
                if ($mediaRecord) {
                    $url = $mediaRecord->getWebpUrl('public') ?: $this->urlResolver?->resolve($lastMedia->id);
                } else {
                    $url = $this->urlResolver?->resolve($lastMedia->id);
                }

                return $this->buildMediaUploadJsonResponse($lastMedia, $url, 201);
            }

            return response()->json([
                'success' => true,
                'status'  => 'ready',
                'duplicate_reused' => false,
                'message' => 'Media uploaded successfully',
                'data' => null,
                'url' => null,
                'location' => null,
            ], 201);
        } catch (\Throwable $e) {
            Log::error('AdminMediaController@store error: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            if (!$request->expectsJson() && !$request->is('api/*')) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['file' => 'Failed to upload media: ' . $e->getMessage()]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload media: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /admin/media/{media}/replace or POST /api/media/{id}/replace
     * Replace media asset with a new file using ReplaceMediaCommand.
     */
    public function replace(Request $request, string|MediaModel $media): JsonResponse|RedirectResponse
    {
        $fileRules = (new UploadMediaRequest())->rules()['file'] ?? ['required', 'file'];
        $request->validate([
            'file' => $fileRules,
        ]);

        $mediaModel = $media instanceof MediaModel ? $media : MediaModel::findOrFail($media);

        if (!$this->userCan($request, 'update', $mediaModel)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $user = $request->user();
        $rawUserId = $user?->getAuthIdentifier() ?? $user?->getKey() ?? $this->uploaderResolver?->currentUserId();
        $userId = (is_int($rawUserId) || is_string($rawUserId)) && $rawUserId !== '' ? $rawUserId : 0;
        $defaultModelType = $user ? get_class($user) : ($this->uploaderResolver?->defaultModelType() ?? (string) config('auth.providers.users.model', ''));
        $context = new MediaContext(
            modelType: (string) ($mediaModel->model_type ?? $defaultModelType),
            modelId: (string) ($mediaModel->model_id ?? (string) $userId),
            collection: (string) ($mediaModel->collection_name ?? 'default'),
            uploadedBy: $userId,
            meta: array_filter([
                'name'     => $request->input('name', $mediaModel->name),
                'alt'      => $request->input('alt_text') ?? $request->input('alt') ?? $mediaModel->getCustomProperty('alt_text'),
                'alt_text' => $request->input('alt_text') ?? $request->input('alt') ?? $mediaModel->getCustomProperty('alt_text'),
                'title'    => $request->input('title') ?? $mediaModel->getCustomProperty('title'),
                'caption'  => $request->input('caption') ?? $mediaModel->getCustomProperty('caption'),
            ], fn ($val) => $val !== null),
        );

        $command = new ReplaceMediaCommand(
            oldMediaId: (string) $mediaModel->id,
            newFile: $request->file('file'),
            context: $context,
        );

        $newMedia = $this->replaceHandler->handle($command);
        $url = $this->urlResolver?->resolve($newMedia->id);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => __('Media replaced successfully'),
                'data' => array_merge($newMedia->toArray(), ['url' => $url]),
                'url' => $url,
            ], 200);
        }

        return redirect()->route('admin.media.index')
            ->with('success', __('Media replaced successfully'));
    }

    public function show(string $id): JsonResponse
    {
        $mediaModel = MediaModel::find($id);
        if ($mediaModel !== null) {
            $this->authorizeRequestUser(request(), 'view', $mediaModel);
        } else {
            $this->authorizeRequestUser(request(), 'viewAny', MediaModel::class);
        }

        $query = new GetMediaQuery($id);
        $media = $this->getMediaHandler->handle($query);

        if (!$media) {
            return response()->json(['success' => false, 'message' => 'Media not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $media]);
    }

    /**
     * API: update media (JSON) using native Spatie setCustomProperty for multilingual SEO metadata.
     */
    public function apiUpdate(UpdateMediaRequest $request, string $id): JsonResponse
    {
        $model = MediaModel::find($id);
        if (!$model) {
            return response()->json(['success' => false, 'message' => 'Media not found'], 404);
        }

        if (!$this->userCan($request, 'update', $model)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $alt = [
            'fa' => $request->input('alt.fa') ?? (is_array($request->input('alt')) ? ($request->input('alt.fa') ?? $request->input('alt')['fa'] ?? null) : $request->input('alt')),
            'en' => $request->input('alt.en') ?? (is_array($request->input('alt')) ? ($request->input('alt.en') ?? $request->input('alt')['en'] ?? null) : null),
        ];

        $description = [
            'fa' => $request->input('description.fa') ?? (is_array($request->input('description')) ? ($request->input('description.fa') ?? $request->input('description')['fa'] ?? null) : $request->input('description')),
            'en' => $request->input('description.en') ?? (is_array($request->input('description')) ? ($request->input('description.en') ?? $request->input('description')['en'] ?? null) : null),
        ];

        $model->setCustomProperty('alt', [
            'fa' => $alt['fa'],
            'en' => $alt['en'],
        ]);
        $model->setCustomProperty('alt_text', [
            'fa' => $alt['fa'],
            'en' => $alt['en'],
        ]);
        $model->setCustomProperty('description', [
            'fa' => $description['fa'],
            'en' => $description['en'],
        ]);
        $model->setCustomProperty('caption', [
            'fa' => $description['fa'],
            'en' => $description['en'],
        ]);
        $model->setCustomProperty('seo', [
            'alt_text' => $alt,
            'caption'  => $description,
        ]);

        if ($request->filled('name')) {
            $model->name = $request->input('name');
        }

        $model->save();

        $dto = null;
        if ($this->updateHandler !== null) {
            try {
                $command = new UpdateMediaCommand(
                    mediaId: $id,
                    alt: (array) $alt,
                    description: (array) $description,
                    name: $request->input('name')
                );
                $dto = $this->updateHandler->handle($command);
            } catch (\Throwable) {
                // Keep resilient
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Media updated successfully',
            'data' => $dto ? $dto->toArray() : $model->fresh(),
        ]);
    }

    /**
     * API: delete media (JSON).
     */
    public function apiDestroy(string $id): JsonResponse
    {
        $media = MediaModel::find($id);
        if (!$media) {
            return response()->json(['success' => false, 'message' => 'Media not found'], 404);
        }

        if (!$this->userCan(request(), 'delete', $media)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        try {
            $dto = DeleteMediaDTO::fromId($id);
            $command = new DeleteMediaCommand($dto);
            $this->deleteHandler->handle($command);
            return response()->json(['success' => true, 'message' => 'Media deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getByCollection(string $collection): JsonResponse
    {
        $this->authorizeRequestUser(request(), 'viewAny', MediaModel::class);

        $media = MediaModel::where('collection_name', $collection)
            ->orderBy('order_column')
            ->get();

        return response()->json(['success' => true, 'data' => $media]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorizeRequestUser($request, 'viewAny', MediaModel::class);

        $request->validate([
            'media_ids' => 'required|array',
            'media_ids.*' => 'required|string'
        ]);

        try {
            foreach ($request->media_ids as $order => $mediaId) {
                $this->repository->updateOrder($mediaId, $order);
            }
            return response()->json(['success' => true, 'message' => 'Media reordered successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * API: bulk delete or detach (JSON).
     */
    public function apiBulkDestroy(BulkDeleteMediaRequest $request): JsonResponse
    {
        $this->authorizeRequestUser($request, 'viewAny', MediaModel::class);

        $ids = $request->validated()['ids'];
        $detach = $request->has('detach') ? $request->boolean('detach') : (config('media.bulk_delete_mode', 'hard') === 'detach');

        if ($detach) {
            $authorizedIds = [];
            $failedIds = [];
            foreach ($ids as $mediaId) {
                $media = MediaModel::find($mediaId);
                if (!$media) {
                    $failedIds[$mediaId] = __('Media not found');
                    continue;
                }
                if (!$this->userCan($request, 'delete', $media)) {
                    $failedIds[$mediaId] = __('Forbidden');
                    continue;
                }
                $authorizedIds[] = $mediaId;
            }
            $count = !empty($authorizedIds) ? $this->repository->detachBulk($authorizedIds) : 0;
            return response()->json([
                'success' => true,
                'message' => __('Successfully detached :count media items', ['count' => $count]),
                'deleted_count' => $count,
                'failed_ids' => $failedIds,
            ]);
        }

        $deletedCount = 0;
        $failedIds = [];
        foreach ($ids as $mediaId) {
            $media = MediaModel::find($mediaId);
            if (!$media) {
                $failedIds[$mediaId] = __('Media not found');
                continue;
            }
            if (!$this->userCan($request, 'delete', $media)) {
                $failedIds[$mediaId] = __('Forbidden');
                continue;
            }
            try {
                $dto = DeleteMediaDTO::fromId($mediaId);
                $command = new DeleteMediaCommand($dto);
                $this->deleteHandler->handle($command);
                $deletedCount++;
            } catch (\Throwable $e) {
                $failedIds[$mediaId] = $e->getMessage();
                Log::warning('Media bulk delete failed', ['media_id' => $mediaId, 'reason' => $e->getMessage()]);
            }
        }
        $message = $deletedCount > 0
            ? __('Successfully deleted :count media files', ['count' => $deletedCount])
            : __('No media deleted');
        if (count($failedIds) > 0) {
            $message .= ' ' . __(':failed failed', ['failed' => count($failedIds)]);
        }
        return response()->json([
            'success' => true,
            'message' => $message,
            'deleted_count' => $deletedCount,
            'failed_ids' => $failedIds,
        ]);
    }

    /**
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

    private function userCan(Request $request, string $ability, mixed $arguments): bool
    {
        $user = $request->user();
        if ($user === null) {
            return false;
        }

        if (method_exists($user, 'can')) {
            return (bool) $user->can($ability, $arguments);
        }

        return Gate::forUser($user)->allows($ability, $arguments);
    }
}
