<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Studiobarg\Media\Application\DTOs\DeleteMediaDTO;
use Studiobarg\Media\Application\DTOs\UploadMediaDTO;
use Studiobarg\Media\Domain\Interfaces\MediaRepositoryInterface;
use Studiobarg\Media\Infrastructure\FileStorage\SpatieMediaAdapter;
use Spatie\MediaLibrary\HasMedia;

/**
 * Replace Media Service
 * 
 * Application service for replacing media files (delete old, upload new)
 */
class ReplaceMediaService
{
    public function __construct(
        private DeleteMediaService $deleteService,
        private UploadMediaService $uploadService,
        private SpatieMediaAdapter $spatieAdapter,
        private MediaRepositoryInterface $repository
    ) {
    }

    /**
     * Replace media file in collection
     * 
     * This will:
     * 1. Delete old media file and its conversions
     * 2. Upload new media file
     * 3. Maintain same collection and order
     * 
     * @param HasMedia $model The model that owns the media
     * @param string $collection Collection name
     * @param UploadedFile $newFile New file to upload
     * @param array $attributes Additional attributes (name, alt_text, etc.)
     * @return \Studiobarg\Media\Domain\Entities\Media
     */
    public function replaceInCollection(
        HasMedia $model,
        string $collection,
        UploadedFile $newFile,
        array $attributes = []
    ): \Studiobarg\Media\Domain\Entities\Media {
        // Get existing media in collection
        $existingMedia = $model->getMedia($collection);
        
        // Delete all existing media in collection
        foreach ($existingMedia as $media) {
            try {
                $deleteDto = DeleteMediaDTO::fromId((string) $media->id, deleteFile: true, deleteConversions: true);
                $this->deleteService->execute($deleteDto);
            } catch (\Exception $e) {
                Log::warning('Failed to delete existing media during replace', [
                    'media_id' => $media->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Upload new media
        $uploadDto = UploadMediaDTO::fromArray(array_merge([
            'file' => $newFile,
            'collection' => $collection,
            'model_type' => get_class($model),
            'model_id' => (string) $model->id,
        ], $attributes));

        return $this->uploadService->execute($uploadDto);
    }

    /**
     * Replace single media file by ID
     * 
     * @param string $mediaId ID of media to replace
     * @param UploadedFile $newFile New file to upload
     * @param array $attributes Additional attributes
     * @return \Studiobarg\Media\Domain\Entities\Media
     */
    public function replaceById(
        string $mediaId,
        UploadedFile $newFile,
        array $attributes = []
    ): \Studiobarg\Media\Domain\Entities\Media {
        // Get existing media
        $existingMedia = $this->repository->findById($mediaId);
        
        if (!$existingMedia) {
            throw new \Exception("Media not found with ID: {$mediaId}");
        }

        // Get collection and model info from existing media
        $collection = $existingMedia->getCollectionName();
        $modelType = $existingMedia->getModelType();
        $modelId = $existingMedia->getModelId();

        // Delete old media
        $deleteDto = DeleteMediaDTO::fromId($mediaId, deleteFile: true, deleteConversions: true);
        $this->deleteService->execute($deleteDto);

        // Upload new media with same collection and model
        $uploadDto = UploadMediaDTO::fromArray(array_merge([
            'file' => $newFile,
            'collection' => $collection,
            'model_type' => $modelType,
            'model_id' => $modelId,
        ], $attributes));

        return $this->uploadService->execute($uploadDto);
    }
}

