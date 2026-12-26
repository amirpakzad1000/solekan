<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Studiobarg\Media\Application\DTOs\UploadMediaDTO;
use Studiobarg\Media\Domain\Entities\Media as MediaEntity;
use Studiobarg\Media\Domain\Exceptions\InvalidMediaException;
use Studiobarg\Media\Domain\Interfaces\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Ports\MediaAttachableResolverInterface;
use Studiobarg\Media\Domain\Ports\MediaUploaderResolverInterface;
use Studiobarg\Media\Domain\Services\MediaValidator;
use Studiobarg\Media\Infrastructure\FileStorage\SpatieMediaAdapter;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

/**
 * Upload Media Service
 *
 * Application service for uploading media files.
 */
class UploadMediaService
{
    public function __construct(
        private MediaValidator $validator,
        private SpatieMediaAdapter $spatieAdapter,
        private MediaRepositoryInterface $repository,
        private ?MediaAttachableResolverInterface $attachableResolver = null,
        private ?MediaUploaderResolverInterface $uploaderResolver = null,
    ) {
    }

    /**
     * Upload media file
     *
     * @throws InvalidMediaException
     */
    public function execute(UploadMediaDTO $dto): MediaEntity
    {
        // Validate file
        $this->validator->validate($dto->file);

        // Reuse existing media record with matching SHA-256 content hash without overwriting metadata or ownership
        $realPath = $dto->file->getRealPath();
        $filePath = ($realPath !== false && $realPath !== '') ? $realPath : $dto->file->getPathname();
        $contentHash = ($filePath && is_file($filePath)) ? (hash_file('sha256', $filePath) ?: null) : null;

        if ($contentHash !== null) {
            $existingModel = MediaModel::query()
                ->where('content_hash', $contentHash)
                ->where('status', '!=', 'failed')
                ->oldest('created_at')
                ->first();

            if ($existingModel !== null) {
                $existingEntity = $this->spatieAdapter->toDomainEntity($existingModel);
                $existingEntity->markDuplicateReused(true);

                Log::info('Duplicate media reused without overwriting existing record', [
                    'media_id' => $existingEntity->getId(),
                    'content_hash' => $contentHash,
                ]);

                return $existingEntity;
            }
        }

        // Resolve attachable owner model without coupling to a concrete User module
        $model = $this->resolveAttachableModel($dto);

        $safeOriginalName = basename(str_replace(["\0", '\\'], ['', '/'], $dto->file->getClientOriginalName()));
        $extension = preg_replace('/[^a-z0-9]/', '', strtolower((string) pathinfo($safeOriginalName, PATHINFO_EXTENSION))) ?: 'bin';
        $safeStorageName = (string) Str::ulid() . '.' . $extension;
        $displayName = trim(strip_tags((string) ($dto->name ?? pathinfo($safeOriginalName, PATHINFO_FILENAME))));
        if ($displayName === '') {
            $displayName = pathinfo($safeStorageName, PATHINFO_FILENAME);
        }

        $uploadedBy = $this->uploaderResolver?->currentUserId() ?? auth()->id();

        // Upload using Spatie Media Library
        $spatieMedia = $this->spatieAdapter->upload(
            model: $model,
            file: $dto->file,
            collection: $dto->collection,
            name: $displayName,
            customProperties: array_merge(
                [
                    'alt_text' => $dto->altText,
                    'caption' => $dto->caption,
                    'original_name' => $safeOriginalName,
                    'storage_filename' => $safeStorageName,
                    'uploaded_by' => $uploadedBy,
                ],
                $dto->customProperties
            )
        );

        if ($contentHash !== null && empty($spatieMedia->content_hash)) {
            $spatieMedia->content_hash = $contentHash;
            $spatieMedia->saveQuietly();
        }

        // Convert Spatie Media to Domain Entity
        $mediaEntity = $this->spatieAdapter->toDomainEntity($spatieMedia);

        // Save to repository
        $savedEntity = $this->repository->save($mediaEntity);

        Log::info('Media uploaded successfully', [
            'media_id' => $savedEntity->getId(),
            'filename' => $savedEntity->getFileName(),
            'collection' => $dto->collection,
            'user_id' => $uploadedBy,
        ]);

        return $savedEntity;
    }

    /**
     * Resolve attachable HasMedia model cleanly via ports.
     *
     * @throws InvalidMediaException
     */
    private function resolveAttachableModel(UploadMediaDTO $dto): HasMedia
    {
        if ($dto->modelType && $dto->modelId) {
            if ($this->attachableResolver !== null) {
                $resolved = $this->attachableResolver->resolve($dto->modelType, (string) $dto->modelId);
                if ($resolved !== null) {
                    return $resolved;
                }
            } elseif (class_exists($dto->modelType) && is_subclass_of($dto->modelType, HasMedia::class)) {
                $model = $dto->modelType::find($dto->modelId);
                if ($model instanceof HasMedia) {
                    return $model;
                }
            }
        }

        $user = $this->uploaderResolver?->currentUser() ?? auth()->user();
        if ($user instanceof HasMedia) {
            return $user;
        }

        throw InvalidMediaException::disguisedMalware('A valid attachable model or authenticated HasMedia owner is required for media upload.');
    }
}

